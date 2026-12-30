<?php

namespace App\Providers;

use App\Interfaces\CityInterface;
use App\Interfaces\ProvinceInterface;
use App\Repositories\CityRepository;
use App\Repositories\ProvinceRepository;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(ProvinceInterface::class, ProvinceRepository::class);
        $this->app->bind(CityInterface::class, CityRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
