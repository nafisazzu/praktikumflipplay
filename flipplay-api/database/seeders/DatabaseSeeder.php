<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(MediaSeeder::class);

        $nafis = User::factory()->create(['name' => 'Nafis', 'email' => 'nafis@flipplay.test']);
        $igfar  = User::factory()->create(['name' => 'igfar', 'email' => 'igfar@flipplay.test']);
        User::factory()->create(['name' => 'Citra', 'email' => 'citra@flipplay.test']);

        // Dipanggil SETELAH 3 user di atas supaya id Nafis=1, igfar=2, Citra=3 (dipakai Postman)
        $this->call(CreatorSeeder::class);

        // Contoh isi koleksi awal (pivot media_user)
        $nafis->media()->attach([
            Media::where('title', 'Attack on Titan')->value('id') => ['status' => 'completed'],
            Media::where('title', 'Spy x Family')->value('id')    => ['status' => 'watching'],
        ]);
        $igfar->media()->attach(Media::where('title', 'Your Name')->value('id'), ['status' => 'plan_to_watch']);
    }
}
