<?php

namespace App\Providers;

use App\SageSvg\SageSvg;
use Log1x\SageSvg\SageSvg as BaseSageSvg;
use Roots\Acorn\Sage\SageServiceProvider as BaseSageServiceProvider;

class SageServiceProvider extends BaseSageServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        parent::register();

        add_action('wp_enqueue_scripts', [$this, 'deferThemeScripts'], 100);
    }

    public function boot()
    {
        parent::boot();

        $this->app->extend(BaseSageSvg::class, function () {
            return new SageSvg($this->app->make('files'));
        });
    }

    /**
     * The theme's builds are plain scripts, so they load deferred (core's
     * loading strategy) rather than as modules: a classic theme gets
     * WordPress's import map in the footer, and a module script that starts
     * loading in the head before it makes Firefox ignore the import map, so
     * core modules such as fit-text fail to import the interactivity package.
     * Real ES modules are enqueued with wp_enqueue_script_module(), which core
     * prints after the import map. Late on wp_enqueue_scripts: blocks register
     * their view scripts on init, the theme enqueues its own before this, and
     * the head prints after. Handles in assets.async_scripts and
     * assets.deferred_scripts are left out: AsyncLoaderServiceProvider adds
     * their attribute, and a second `defer` makes Chrome drop the nonce of a
     * script with a duplicated attribute, so the CSP blocks it.
     */
    public function deferThemeScripts(): void
    {
        $scripts = wp_scripts();
        foreach (array_keys($scripts->registered) as $handle) {
            if (
                (str_starts_with($handle, 'sage/') || str_starts_with($handle, 'gds-'))
                && ! $scripts->get_data($handle, 'strategy')
                && ! in_array($handle, config('assets.async_scripts'))
                && ! in_array($handle, config('assets.deferred_scripts'))
            ) {
                $scripts->add_data($handle, 'strategy', 'defer');
            }
        }
    }
}
