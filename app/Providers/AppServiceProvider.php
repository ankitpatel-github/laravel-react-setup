<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\FileViewFinder;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->configureInertiaModulePages();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
    }

    /**
     * Make Inertia's server-side page locator aware of module pages.
     *
     * A page named "Blog/Index" is located in
     * modules/<Blog>/resources/js/Pages first, then falls back to the
     * application's own pages directory.
     */
    protected function configureInertiaModulePages(): void
    {
        $this->app->bind('inertia.view-finder', function ($app) {
            return new class($app['files'], $app['config']->get('inertia.pages.paths'), $app['config']->get('inertia.pages.extensions')) extends FileViewFinder
            {
                /**
                 * Locate a page component in enabled modules before falling
                 * back to the application's own pages.
                 *
                 * @param  string  $name
                 * @param  string[]  $paths
                 *
                 * @throws \InvalidArgumentException
                 */
                protected function findInPaths($name, $paths): string
                {
                    $segments = explode('/', (string) $name);
                    $modulePath = base_path('modules/'.array_shift($segments));

                    if (count($segments) > 0 && is_dir($modulePath)) {
                        $relativePath = implode('/', $segments);

                        foreach ($this->extensions as $extension) {
                            $modulePage = $modulePath.'/resources/js/Pages/'.$relativePath.'.'.$extension;

                            if (strlen($modulePage) < PHP_MAXPATHLEN - 1 && $this->files->exists($modulePage)) {
                                return $modulePage;
                            }
                        }
                    }

                    return parent::findInPaths($name, $paths);
                }
            };
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
