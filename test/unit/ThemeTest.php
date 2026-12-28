<?php

use App\Providers\SageServiceProvider;
use Illuminate\Support\Facades\Blade;

class ThemeTest extends WP_UnitTestCase
{
    public function test_theme_boots()
    {
        $this->assertTrue(
            \app()->providerIsLoaded(SageServiceProvider::class),
            'Sage provider is loaded'
        );

        do_action('wp_enqueue_scripts');
        $this->assertTrue(
            wp_script_is('sage/app.js'),
            'app.js is enqueued'
        );
    }

    public function test_theme_scripts_load_deferred_not_as_modules()
    {
        wp_register_script('gds-defer-test', 'https://example.test/a.js', [], null);
        wp_register_script('other-defer-test', 'https://example.test/b.js', [], null);
        do_action('wp_enqueue_scripts');

        $this->assertSame('defer', wp_scripts()->get_data('gds-defer-test', 'strategy'));
        $this->assertFalse(wp_scripts()->get_data('other-defer-test', 'strategy'), 'other plugins\' scripts are left alone');

        $html = get_echo('wp_print_scripts', ['gds-defer-test']);
        $this->assertMatchesRegularExpression('/<script[^>]*\sdefer[^>]*src="https:\/\/example\.test\/a\.js/', $html);
        $this->assertStringNotContainsString('type="module"', $html);
    }

    public function test_deferred_theme_scripts_print_one_defer()
    {
        do_action('wp_enqueue_scripts');

        // Chrome ignores the nonce of a script with a duplicated attribute,
        // so a second `defer` gets app.js blocked by the CSP.
        $html = get_echo('wp_print_scripts', ['sage/app.js']);
        $this->assertMatchesRegularExpression('/<script[^>]*id="sage\/app\.js-js"/', $html);
        preg_match('/<script[^>]*id="sage\/app\.js-js"[^>]*>/', $html, $tag);
        $this->assertSame(1, preg_match_all('/\sdefer[\s=>]/', $tag[0]), $tag[0]);
    }

    public function test_async_theme_scripts_stay_async()
    {
        foreach (config('assets.async_scripts') as $handle) {
            wp_register_script($handle, "https://example.test/{$handle}", [], null);
        }
        do_action('wp_enqueue_scripts');

        foreach (config('assets.async_scripts') as $handle) {
            $this->assertFalse(wp_scripts()->get_data($handle, 'strategy'), "{$handle} isn't deferred");
        }
    }

    public function test_polylang_localizes_home_url_in_blade()
    {
        // Polylang matches the file that calls home_url() against this list.
        $caller = null;
        add_filter('home_url', function ($url) use (&$caller) {
            foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS) as $frame) {
                if ($frame['function'] === 'home_url') {
                    $caller = $frame['file'];
                }
            }

            return $url;
        });
        Blade::render("{{ home_url('/') }}");

        $allowed = array_column(apply_filters('pll_home_url_white_list', []), 'file');
        $this->assertNotEmpty($allowed);
        $this->assertStringStartsWith($allowed[0].'/', $caller);
    }
}
