<?php

namespace App\Providers;

use App\Models\MovieShow;
use App\Observers\MovieShowObserver;
use App\Repositories\Contracts\MovieRepositoryInterface;
use App\Repositories\MovieRepository;
use App\Services\ExternalApi\Contracts\MovieApiInterface;
use App\Services\ExternalApi\Http\ApiAuthenticator;
use App\Services\ExternalApi\Http\ApiClient;
use App\Services\ExternalApi\TmdbApiService;
use App\Services\Payment\Contracts\PaymentGatewayInterface;
use App\Services\Payment\RazorpayService;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Razorpay\Api\Api as Razorpay;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(ApiAuthenticator::class, function () {
            return new ApiAuthenticator(
                apiKey: config('services.tmdb.api_key')
            );
        });

        $this->app->singleton(ApiClient::class, function ($app) {
            return new ApiClient(
                auth: $app->make(ApiAuthenticator::class),
                baseUrl: config('services.tmdb.base_url'),
            );
        });

        $this->app->singleton(Razorpay::class, function () {
            return new Razorpay(
                config('razorpay.key_id'),
                config('razorpay.key_secret_id')
            );
        });

        $this->app->bind(MovieRepositoryInterface::class, MovieRepository::class);
        $this->app->bind(MovieApiInterface::class, TmdbApiService::class);
        $this->app->bind(PaymentGatewayInterface::class, RazorpayService::class);
    }

    public function boot(): void
    {
        Route::patterns([
            'theater'    => '[0-9]{1,18}',
            'screen'     => '[0-9]{1,18}',
            'seat'       => '[0-9]{1,18}',
            'movie_show' => '[0-9]{1,18}',
            'show'       => '[0-9]{1,18}',
            'booking'    => '[0-9]{1,18}',
            'user'       => '[0-9]{1,18}',
        ]);

        MovieShow::observe(MovieShowObserver::class);
    }
}
