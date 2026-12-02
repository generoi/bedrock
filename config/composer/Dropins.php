<?php

namespace Genero\Composer;

use Composer\Script\Event;
use Koodimonni\Composer\Dropin;

/**
 * Places the files composer.json's extra.dropin-paths names on every install.
 *
 * koodimonni/composer-dropin-installer copies them only when a package is
 * installed or updated, so a vendor/ copied from another checkout or release
 * holds the packages but none of their gitignored drop-ins, and `composer
 * install` leaves it that way. With "dropin-installer": "copy" the sources stay
 * in vendor/, so copying them again is safe on every run.
 */
class Dropins
{
    public static function place(Event $event): void
    {
        $composer = $event->getComposer();
        $root = $composer->getPackage();

        if (empty($root->getExtra()['dropin-paths'])) {
            return;
        }
        // In move mode the sources have left vendor/: only a reinstall brings them back.
        if (($root->getConfig()['dropin-installer'] ?? null) !== 'copy') {
            return;
        }

        $dropin = new Dropin;
        $dropin->activate($composer, $event->getIO());

        foreach ($composer->getRepositoryManager()->getLocalRepository()->getCanonicalPackages() as $package) {
            $dropin->dropNewFiles($package);
        }
    }
}
