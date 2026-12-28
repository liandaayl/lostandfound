<?php

namespace App\Providers;

use App\Models\Kampus;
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
        View::composer('layouts.app', function ($view): void {
            try {
                $navKampusList = Kampus::query()
                    ->orderBy('nama_kampus')
                    ->get(['id_kampus', 'nama_kampus', 'alamat_kota']);
            } catch (\Throwable) {
                $navKampusList = collect();
            }

            $view->with('navKampusList', $navKampusList);
        });
    }
}
