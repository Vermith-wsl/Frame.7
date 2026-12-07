<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $jeparaId = DB::table('branches')->insertGetId([
            'city' => 'Jepara',
            'name' => 'FRAME.07 JEPARA KARTINI',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $semarangId = DB::table('branches')->insertGetId([
            'city' => 'Semarang',
            'name' => 'FRAME.07 Semarang Simpang',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $jogjaId = DB::table('branches')->insertGetId([
            'city' => 'Yogyakarta',
            'name' => 'FRAME.07 Jogja Kotabaru',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $bandungId = DB::table('branches')->insertGetId([
            'city' => 'Bandung',
            'name' => 'FRAME.07 Bandung Dago',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('studios')->insert([
            [
                'branch_id' => $jeparaId,
                'code' => 'JPR-01',
                'theme_name' => 'CHROME & RETRO BOOMBOX',
                'vibe_desc' => 'Silver metallic, convex mirror & boombox 00s',
                'base_price' => 65000,
                'capacity' => 4,
                'duration_minutes' => 20,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'branch_id' => $jeparaId,
                'code' => 'JPR-02',
                'theme_name' => 'CRIMSON POSTER ROOM',
                'vibe_desc' => 'Steel grey, retro TV & crimson props',
                'base_price' => 70000,
                'capacity' => 4,
                'duration_minutes' => 20,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'branch_id' => $semarangId,
                'code' => 'SMG-01',
                'theme_name' => 'MATRIX VELVET 2001',
                'vibe_desc' => 'Matte black & laser crimson',
                'base_price' => 70000,
                'capacity' => 4,
                'duration_minutes' => 20,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'branch_id' => $jogjaId,
                'code' => 'JOG-01',
                'theme_name' => 'RETRO DIGICAM 00S',
                'vibe_desc' => 'CCD flash & poster wall',
                'base_price' => 60000,
                'capacity' => 3,
                'duration_minutes' => 20,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'branch_id' => $bandungId,
                'code' => 'BDG-01',
                'theme_name' => 'MILLENNIUM GLITCH',
                'vibe_desc' => 'Chrome mirror & Y2K cyber wall',
                'base_price' => 75000,
                'capacity' => 4,
                'duration_minutes' => 20,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        DB::table('addons')->insert([
            ['name' => 'Cetak Ekstra 2R (2 Strips)', 'category' => 'PRINT', 'price' => 20000, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Frame Akrilik Silver Y2K', 'category' => 'FRAME', 'price' => 35000, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Properti Y2K (Kacamata Visor & Retro Mic)', 'category' => 'PROPS', 'price' => 15000, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'All Raw Softfile + GIF Loop', 'category' => 'DIGITAL', 'price' => 30000, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Tambah Waktu Sesi (+10 Menit)', 'category' => 'TIME', 'price' => 25000, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
}