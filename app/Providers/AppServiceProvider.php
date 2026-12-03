<?php

namespace App\Providers;

use App\Models\Perbaikan;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Notifikasi di header panel staf: mobil yang lewat target.
        View::composer('components.staf', function ($view) {
            $view->with('notifTelat', once(fn () => Perbaikan::with(['kendaraan', 'tahap', 'targetTahaps'])
                ->where('status', 'proses')
                ->get()
                ->filter->isTelat()
                ->unique('kendaraan_id') // 1 notifikasi per mobil
                ->values()));
        });
    }
}
