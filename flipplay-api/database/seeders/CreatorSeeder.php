<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Akun creator hanya dibuat lewat seeder (tidak bisa lewat register).
 * Login: creator@flipplay.test / password
 */
class CreatorSeeder extends Seeder
{
    public function run(): void
    {
        // role tidak ada di $fillable -> di-set eksplisit lewat forceFill
        $creator = User::firstOrNew(['email' => 'creator@flipplay.test']);
        $creator->forceFill([
            'name'     => 'Creator FlipPlay',
            'password' => 'password',          // otomatis di-hash oleh cast 'hashed'
            'role'     => User::ROLE_CREATOR,
        ])->save();
    }
}
