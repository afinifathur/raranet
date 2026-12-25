<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Gate;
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
        $trustedProxies = (string) config('app.trusted_proxies', '');
        if ($trustedProxies !== '') {
            TrustProxies::at(
                $trustedProxies === '*'
                    ? '*'
                    : array_values(array_filter(array_map('trim', explode(',', $trustedProxies))))
            );
        }

        // OWNER always has full authority across all abilities.
        Gate::before(fn (User $user): ?bool => $user->isOwner() ? true : null);

        $operationalCheck = static fn (User $user): bool => in_array(
            $user->role,
            [UserRole::OWNER, UserRole::ADMIN],
            true
        );

        // Operational abilities (OWNER & ADMIN)
        Gate::define('dashboard.view', $operationalCheck);
        Gate::define('customers.view', $operationalCheck);
        Gate::define('customers.create', $operationalCheck);
        Gate::define('customers.update', $operationalCheck);
        Gate::define('billings.view', $operationalCheck);
        Gate::define('billings.generate', $operationalCheck);
        Gate::define('billings.wa_track', $operationalCheck);
        Gate::define('payments.view', $operationalCheck);
        Gate::define('payments.create', $operationalCheck);
        Gate::define('reports.view', $operationalCheck);

        // Owner-only abilities (ADMIN denied)
        Gate::define('customers.delete', static fn (): bool => false);
        Gate::define('packages.manage', static fn (): bool => false);
        Gate::define('regions.manage', static fn (): bool => false);
        Gate::define('users.manage', static fn (): bool => false);
        Gate::define('settings.manage', static fn (): bool => false);
    }
}
