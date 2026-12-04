<?php

use App\Models\Store;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('app:bootstrap', function () {
    $storageLink = public_path('storage');
    if (! is_link($storageLink) && ! file_exists($storageLink)) {
        try {
            $this->call('storage:link');
        } catch (\Throwable $e) {
            $this->warn('storage:link skipped: '.$e->getMessage());
        }
    }

    $this->call('migrate', ['--force' => true]);

    if (Store::count() === 0) {
        $this->info('Database empty, seeding SimulationSeeder...');
        $this->call('db:seed', [
            '--class' => 'SimulationSeeder',
            '--force' => true,
        ]);
    }
})->purpose('Prepare storage symlink, database migrations, and initial store catalog');
