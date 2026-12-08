<?php

namespace App\Csp;

use Spatie\Csp\Directive;
use Spatie\Csp\Policy;
use Spatie\Csp\Presets\MetaPixel as BaseMetaPixel;

class MetaPixel extends BaseMetaPixel
{
    public function configure(Policy $policy): void
    {
        parent::configure($policy);

        // fbevents.js loads from connect.facebook.net and sends error/telemetry requests there.
        $policy->add([Directive::IMG, Directive::CONNECT], 'connect.facebook.net');
    }
}
