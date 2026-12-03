<?php

use App\Providers\SageServiceProvider;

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
        $tag = apply_filters('script_loader_tag', '<script src="https://example.test/a.js" id="gds-a-js"></script>', 'gds-a', 'https://example.test/a.js');
        $this->assertStringContainsString('<script defer ', $tag);
        $this->assertStringNotContainsString('type="module"', $tag);

        $async = apply_filters('script_loader_tag', '<script async src="https://example.test/b.js" id="gds-b-js"></script>', 'gds-b', 'https://example.test/b.js');
        $this->assertStringNotContainsString('defer', $async);
    }

    public function test_printed_theme_script_keeps_inline_scripts_classic()
    {
        wp_register_script('gds-print-test', 'https://example.test/c.js', [], null);
        wp_add_inline_script('gds-print-test', 'window.gdsPrintTest = 1;', 'before');

        $html = get_echo('wp_print_scripts', ['gds-print-test']);

        $this->assertMatchesRegularExpression('/<script(?![^>]*\sdefer)[^>]*>(?:(?!<\/script>).)*window\.gdsPrintTest = 1;/s', $html, 'the inline script is not deferred');
        $this->assertSame(1, preg_match_all('/<script[^>]*\sdefer[\s>][^>]*src="https:\/\/example\.test\/c\.js[?"]/', $html), 'the src tag is deferred once');
        $this->assertStringNotContainsString('type="module"', $html);
    }
}
