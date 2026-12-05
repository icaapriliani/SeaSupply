<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    /**
     * Memperbarui email akun bawaan dari @seasupply.local ke @seasupply.com
     * dan menyederhanakan kata sandi bawaan menjadi 12345 agar mudah diingat.
     */
    public function up(): void
    {
        $newHash = Hash::make('12345');

        $localUsers = DB::table('users')
            ->where('email', 'like', '%@seasupply.local')
            ->get();

        foreach ($localUsers as $user) {
            $newEmail = str_replace('@seasupply.local', '@seasupply.com', $user->email);
            $collision = DB::table('users')->where('email', $newEmail)->exists();

            if (! $collision) {
                DB::table('users')
                    ->where('id', $user->id)
                    ->update([
                        'email'      => $newEmail,
                        'password'   => $newHash,
                        'updated_at' => now(),
                    ]);
            }
        }

        // Pastikan seluruh akun default berdomain @seasupply.com juga memakai sandi baru 12345
        DB::table('users')
            ->whereIn('email', [
                'hasan@seasupply.com',
                'rian@seasupply.com',
                'budi@seasupply.com',
                'ahmad.pamekasan@seasupply.com',
                'siti.sumenep@seasupply.com',
            ])
            ->update([
                'password'   => $newHash,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        $oldHash = Hash::make('password123');

        $comUsers = DB::table('users')
            ->whereIn('email', [
                'hasan@seasupply.com',
                'rian@seasupply.com',
                'budi@seasupply.com',
                'ahmad.pamekasan@seasupply.com',
                'siti.sumenep@seasupply.com',
            ])
            ->get();

        foreach ($comUsers as $user) {
            $oldEmail = str_replace('@seasupply.com', '@seasupply.local', $user->email);
            if (! DB::table('users')->where('email', $oldEmail)->exists()) {
                DB::table('users')
                    ->where('id', $user->id)
                    ->update([
                        'email'      => $oldEmail,
                        'password'   => $oldHash,
                        'updated_at' => now(),
                    ]);
            }
        }
    }
};
