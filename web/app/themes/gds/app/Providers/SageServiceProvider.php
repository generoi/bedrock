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

        add_filter('script_loader_tag', [$this, 'scriptLoaderTag'], 11, 3);
    }

    public function boot()
    {
        parent::boot();

        $this->app->extend(BaseSageSvg::class, function () {
            return new SageSvg($this->app->make('files'));
        });
    }

    /**
     * The theme's builds are plain scripts, so they load deferred rather than
     * as modules: a classic theme gets WordPress's import map in the footer,
     * and a module script that starts loading in the head before it makes
     * Firefox ignore the import map, so core modules such as fit-text fail to
     * import the interactivity package. Real ES modules are enqueued with
     * wp_enqueue_script_module(), which core prints after the import map.
     */
    public function scriptLoaderTag(string $tag, string $handle, string $src): string
    {
        if (str_starts_with($handle, 'sage/') || str_starts_with($handle, 'gds-')) {
            return preg_replace('/<script(?![^>]*\s(?:async|defer)[\s=>])(?=[^>]*\ssrc=)/', '<script defer', $tag);
        }

        return $tag;
    }
}
