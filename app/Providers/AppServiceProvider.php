<?php

namespace App\Providers;

use App\Models\Favorite;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (app()->environment('production') || request()->header('x-forwarded-proto') === 'https') {
            URL::forceScheme('https');
        }

        View::composer('layouts.buyer', function ($view) {
            $navFavoriteCount = 0;
            if (Auth::check() && Schema::hasTable('favorites')) {
                $navFavoriteCount = Favorite::where('user_id', Auth::id())->count();
            }
            $view->with('navFavoriteCount', $navFavoriteCount);
        });
    }
}
