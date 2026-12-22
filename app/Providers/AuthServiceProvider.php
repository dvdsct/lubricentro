<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        //
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        Gate::define('editar-precio-venta', fn ($user) => $user->hasRole('cajero'));

        Gate::define('ver-menu-productos', function ($user) {
            return $user->hasRole('cajero') || $user->canAny(['stock', 'ver-productos']);
        });

        Gate::define('ver-menu-general', function ($user) {
            return !$user->hasAnyRole(['mecánico', 'lavadero', 'maestranza', 'empleado']);
        });

        Gate::define('ver-historial-personal', function ($user) {
            return $user->hasAnyRole(['mecánico', 'lavadero', 'maestranza', 'empleado']) || $user->hasRole('admin');
        });
    }
}
