<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Ambil ID User Utama dari .env
        // Jika di .env kosong, pakai default '12e0...' (Punya Anda)
        $mainUserId = env('DEV_DEFAULT_USER_ID', '12e091b8-f227-4a58-8061-dc4a100c60f1');

        // 2. Buat User Utama (Dosen yang Login)
        User::create([
            'id' => $mainUserId, 
            'name' => 'Abdullah Ubaid',
            'email' => 'dosen@del.ac.id',
            'password' => Hash::make('password'),
        ]);

        // 3. Dosen Dummy 1 (Budi)
        User::create([
            'id' => '22e091b8-f227-4a58-8061-dc4a100c60f2',
            'name' => 'Dr. Budi Santoso',
            'email' => 'budi@del.ac.id',
            'password' => Hash::make('password'),
        ]);

        // 4. Dosen Dummy 2 (Siti)
        User::create([
            'id' => '33e091b8-f227-4a58-8061-dc4a100c60f3',
            'name' => 'Siti Aminah, M.T.',
            'email' => 'siti@del.ac.id',
            'password' => Hash::make('password'),
        ]);

        // 5. Dosen Dummy 3 (Rahmat)
        User::create([
            'id' => '44e091b8-f227-4a58-8061-dc4a100c60f4',
            'name' => 'Prof. Rahmat Hidayat',
            'email' => 'rahmat@del.ac.id',
            'password' => Hash::make('password'),
        ]);

        // 6. User Test Tambahan (Opsional)
        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);
    }
}