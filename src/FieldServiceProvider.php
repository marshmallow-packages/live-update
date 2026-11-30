<?php

namespace Marshmallow\LiveUpdate;

use Laravel\Nova\Nova;
use Laravel\Nova\Events\ServingNova;
use Laravel\Nova\Http\Middleware\Authenticate;
use Laravel\Nova\Http\Middleware\Authorize;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class FieldServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        $this->app->booted(function () {
            $this->routes();
        });

        Nova::serving(function (ServingNova $event) {
            Nova::script('live-update', __DIR__ . '/../dist/js/field.js');
            Nova::style('live-update', __DIR__ . '/../dist/css/field.css');
        });
    }

    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Register the tool's routes.
     *
     * @return void
     */
    protected function routes()
    {
        if ($this->app->routesAreCached()) {
            return;
        }

        // The `nova` group holds no authentication since Nova 4. Authenticate
        // and Authorize (the `viewNova` gate) are added explicitly, so the
        // routes do not depend on the `nova.api_middleware` config of a project.
        Route::middleware(['nova', Authenticate::class, Authorize::class])
            ->prefix('live-update')
            ->group(__DIR__ . '/../routes/api.php');
    }
}
