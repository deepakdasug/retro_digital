<?php

namespace App\Providers;

use App\Http\Responses\LoginResponse;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Support\Facades\View::composer([
            'services.sections.service-home-blog',
            'services.sections.service-home-faq',
            'services.sections.service-faq-section',
            'services.sections.service-section-layout',
        ], function ($view): void {
            if (request()->is('admin/*')) {
                return;
            }

            $data = $view->getData()['data'] ?? [];
            $name = $view->name();
            $type = $view->getData()['sectionType'] ?? '';
            if ($name === 'services.sections.service-home-blog') {
                $data['items'] = \App\Support\PageContent::blogItems();
            } elseif ($name !== 'services.sections.service-section-layout' || $type === 'seo_faq') {
                $data['items'] = \App\Support\PageContent::faqItems();
            }
            $view->with('data', $data);
        });

        // Super-admin & is_admin bypass all permission checks
        Gate::before(function ($user, $ability) {
            if ($user->is_admin || (method_exists($user, 'hasRole') && $user->hasRole('super-admin'))) {
                return true;
            }
        });
    }
}
