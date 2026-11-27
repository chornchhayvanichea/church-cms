<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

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
        // Local work must never touch the production bucket. A wrong MEDIA_DISK
        // once wrote a test upload to R2, so make it a hard error here instead of
        // a value to remember.
        if (app()->environment('local', 'testing') && config('media-library.disk_name') === 'r2') {
            throw new RuntimeException(
                'MEDIA_DISK=r2 is refused in the local/testing environment. Use MEDIA_DISK=public.'
            );
        }

        ResetPassword::createUrlUsing(function (object $notifiable, string $token) {
            return config('app.frontend_url')."/password-reset/$token?email={$notifiable->getEmailForPasswordReset()}";
        });
    }
}
