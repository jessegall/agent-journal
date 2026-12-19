<?php

declare(strict_types=1);

namespace Tests\Support\InstallerWalk;

use RuntimeException;
use Tests\Support\ScreenWalk\WalkedScreen;

/**
 * Every screen of the installer, read from installer/menus, and the one a terminal shows.
 */
final class InstallerScreenRegistry
{
    /**
     * @var array<string, WalkedScreen>|null
     */
    private static array|null $screens = null;

    /**
     * Every screen of the installer by its key, the name of its file.
     *
     * @return array<string, WalkedScreen>
     */
    public static function all(): array
    {
        return self::$screens ??= self::read();
    }

    /**
     * The screen of the key.
     */
    public static function of(string $key): WalkedScreen
    {
        return self::all()[$key] ?? throw new RuntimeException("The installer has no screen {$key}.");
    }

    /**
     * The screen whose fixed texts the terminal shows, the one with the most of them when several fit; none when no
     * screen fits.
     */
    public static function identify(string $shown): WalkedScreen|null
    {
        $plain = WalkedScreen::plain($shown);
        $best = null;
        $bestCount = 0;

        foreach (self::all() as $screen) {
            $count = $screen->matchCount($plain);

            if ($count !== null && $count > $bestCount) {
                $best = $screen;
                $bestCount = $count;
            }
        }

        return $best;
    }

    /**
     * The installer's screens, read from their files.
     *
     * @return array<string, WalkedScreen>
     */
    private static function read(): array
    {
        $screens = [];
        $paths = glob(dirname(__DIR__, 3).'/installer/menus/*.json') ?: [];

        foreach ($paths as $path) {
            $json = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
            $screen = WalkedScreen::fromJson(basename($path, '.json'), $json);

            $screens[$screen->key] = $screen;
        }

        return $screens;
    }
}
