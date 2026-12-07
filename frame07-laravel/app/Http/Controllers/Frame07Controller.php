<?php

namespace App\Http\Controllers;

use App\Models\Addon;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Studio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Frame07Controller extends Controller
{
    private array $packages = [
        'Solo Basic (Tanpa Aksesoris)' => 50000,
        'Couple / Duo Y2K Session' => 85000,
        'Squad / Group (Max 4 Org)' => 110000,
    ];

    private array $slots = [
        '09:00 - 09:20',
        '09:30 - 09:50',
        '10:00 - 10:20',
        '10:30 - 10:50',
        '11:00 - 11:20',
        '13:00 - 13:20',
        '13:30 - 13:50',
        '14:00 - 14:20',
        '15:00 - 15:20',
        '16:00 - 16:20',
    ];

    public function index(Request $request)
    {
        $branches = Branch::with('studios')->orderBy('id')->get();
        $selectedBranchId = $request->query('branch_id') ? (int) $request->query('branch_id') : null;

        $studios = Studio::with('branch')
            ->when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
            ->orderBy('code')
            ->get();

        $addons = Addon::orderBy('id')->get();

        return view('frame07.index', [
            'branches' => $branches,
            'selectedBranchId' => $selectedBranchId,
            'studios' => $studios,
            'addons' => $addons,
            'packages' => $this->packages,
            'slots' => $this->slots,
        ]);
    }

    public function storeBooking(Request $request)
    {
        $data = $request->validate([
            'customer_name' => 'required|string|max:120',
            'customer_phone' => 'required|string|max:30',
            'studio_id' => 'required|exists:studios,id',
            'package_label' => 'required|string|max:120',
            'session_date' => 'required|date',
            'session_slot' => 'required|string|max:30',
            'is_ldr_gift' => 'nullable|boolean',
            'recipient_name' => 'nullable|string|max:120',
            'surprise_message' => 'nullable|string|max:1000',
            'addon_qty' => 'nullable|array',
            'addon_qty.*' => 'nullable|integer|min:0|max:20',
        ]);

        // Anti-bentrok jadwal pada studio, tanggal, dan slot yang sama
        $conflict = Booking::where('studio_id', $data['studio_id'])
            ->whereDate('session_date', $data['session_date'])
            ->where('session_slot', $data['session_slot'])
            ->whereNotIn('status', ['cancelled', 'rejected'])
            ->exists();

        if ($conflict) {
            return back()
                ->withInput()
                ->withErrors(['session_slot' => 'Slot jam tersebut sudah terisi untuk booth & tanggal ini. Pilih slot lain ya!']);
        }

        $studio = Studio::findOrFail($data['studio_id']);
        $packagePrice = $this->packages[$data['package_label']] ?? 50000;
        $addonQtys = $data['addon_qty'] ?? [];
        $addonsMap = Addon::whereIn('id', array_keys($addonQtys))->get()->keyBy('id');

        $addonTotal = 0;
        $pivotRows = [];
        foreach ($addonQtys as $addonId => $qty) {
            $qty = (int) $qty;
            if ($qty > 0 && isset($addonsMap[$addonId])) {
                $unitPrice = (int) $addonsMap[$addonId]->price;
                $addonTotal += $qty * $unitPrice;
                $pivotRows[$addonId] = [
                    'qty' => $qty,
                    'unit_price' => $unitPrice,
                ];
            }
        }

        $totalPrice = (int) $studio->base_price + (int) $packagePrice + $addonTotal;
        $code = 'F07-' . strtoupper(Str::random(6));

        $booking = DB::transaction(function () use (
            $code, $studio, $data, $packagePrice, $totalPrice, $pivotRows
        ) {
            $b = Booking::create([
                'booking_code' => $code,
                'studio_id' => $studio->id,
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'],
                'package_label' => $data['package_label'],
                'package_price' => $packagePrice,
                'session_date' => $data['session_date'],
                'session_slot' => $data['session_slot'],
                'total_price' => $totalPrice,
                'is_ldr_gift' => !empty($data['is_ldr_gift']),
                'recipient_name' => !empty($data['is_ldr_gift']) ? ($data['recipient_name'] ?? null) : null,
                'surprise_message' => !empty($data['is_ldr_gift']) ? ($data['surprise_message'] ?? null) : null,
                'status' => 'waiting_verification',
            ]);

            if (!empty($pivotRows)) {
                $b->addons()->attach($pivotRows);
            }

            return $b;
        });

        return redirect()
            ->route('eticket.show', ['code' => $booking->booking_code])
            ->with('success', 'Reservasi berhasil dibuat! Silakan unggah bukti pembayaran.');
    }

    public function eticket(Request $request, ?string $code = null)
    {
        $searchCode = strtoupper(trim($code ?? $request->query('code', '')));
        $booking = null;

        if ($searchCode !== '') {
            $booking = Booking::with(['studio.branch', 'addons'])
                ->where('booking_code', $searchCode)
                ->first();
        }

        return view('frame07.eticket', [
            'booking' => $booking,
            'searchCode' => $searchCode,
        ]);
    }

    public function uploadProof(Request $request, string $code)
    {
        $booking = Booking::where('booking_code', strtoupper($code))->firstOrFail();

        $request->validate([
            'payment_proof' => 'required|image|max:4096',
        ]);

        $path = $request->file('payment_proof')->store('proofs', 'public');

        $booking->update([
            'payment_proof' => $path,
            'status' => 'waiting_verification',
        ]);

        return back()->with('success', 'Bukti pembayaran berhasil diunggah. Menunggu konfirmasi admin.');
    }

    public function gallery()
    {
        $items = Booking::with('studio.branch')
            ->whereNotNull('photo_gallery_url')
            ->where('photo_gallery_url', '!=', '')
            ->latest()
            ->get();

        return view('frame07.gallery', ['items' => $items]);
    }

    public function adminIndex()
    {
        $bookings = Booking::with(['studio.branch', 'addons'])
            ->latest()
            ->get();

        return view('frame07.admin', ['bookings' => $bookings]);
    }

    public function adminConfirm(Booking $booking)
    {
        $booking->update(['status' => 'confirmed']);
        return back()->with('success', "Booking {$booking->booking_code} dikonfirmasi (CONFIRMED).");
    }

    public function adminCheckin(Request $request)
    {
        $data = $request->validate([
            'booking_code' => 'required|string|max:30',
        ]);

        $booking = Booking::where('booking_code', strtoupper(trim($data['booking_code'])))->first();

        if (!$booking) {
            return back()->withErrors(['booking_code' => 'Kode booking tidak ditemukan.']);
        }

        $booking->update(['status' => 'checked_in']);
        return back()->with('success', "Check-in berhasil untuk {$booking->booking_code} ({$booking->customer_name}).");
    }

    public function adminGallery(Request $request, Booking $booking)
    {
        $data = $request->validate([
            'photo_gallery_url' => 'required|url|max:500',
        ]);

        $booking->update([
            'photo_gallery_url' => $data['photo_gallery_url'],
            'status' => 'completed',
        ]);

        return back()->with('success', "Link galeri untuk {$booking->booking_code} disimpan.");
    }
}