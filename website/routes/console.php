<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::command('stok:ringkasan-harian')->everyMinute();

Artisan::command('app:seed-jika-kosong', function () {
    if (\App\Models\User::count() === 0) {
        $this->info('Database masih kosong, menjalankan DatabaseSeeder...');
        $this->call('db:seed', ['--force' => true]);
    }
})->purpose('Jalankan DatabaseSeeder satu kali saat tabel users masih kosong');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
