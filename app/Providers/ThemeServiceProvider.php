<?php

namespace App\Providers;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class ThemeServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     *
     * @return void
     */
    public function register()
    {
    }

    /**
     * Bootstrap services.
     *
     * @return void
     */
    public function boot()
    {
        $theme = Schema::hasTable('themes') ? site_theme() : 'default';
        $views = __DIR__.'/../../resources/views/frontend/'.$theme;
        $this->loadViewsFrom($views, 'frontend');

    }
}
