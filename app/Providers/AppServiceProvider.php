<?php

namespace App\Providers;

use App\Auth\PenggunaUserProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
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
        Model::preventLazyLoading(! $this->app->isProduction());

        DB::prohibitDestructiveCommands((bool) config('database.lindungi_perintah_destruktif'));

        Auth::provider('pengguna', fn ($app, array $config): PenggunaUserProvider => new PenggunaUserProvider($app['hash'], $config['model']));

        Carbon::setLocale('id');

        Blade::directive('rupiah', fn (string $nilai): string => "<?php echo ((int) ({$nilai}) < 0 ? '-' : '').'Rp'.number_format(abs((int) ({$nilai})), 0, ',', '.'); ?>");
    }
}
