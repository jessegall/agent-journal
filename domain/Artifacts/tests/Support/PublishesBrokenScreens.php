<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Support;

use App\Engine\Actors\Contracts\Actor;

/**
 * Publishes a version with one screen that is shown and one that is not.
 */
trait PublishesBrokenScreens
{
    use PublishesArtifacts;

    /**
     * A screen of two symbols that draw each other, which no writer shows.
     */
    private const string CIRCLE = '<svg><symbol id="a"><use href="#b"/></symbol>'
        .'<symbol id="b"><use href="#a"/></symbol><use href="#a"/></svg>';

    /**
     * Publishes the screens home and loop on the version, with what loop holds.
     */
    private function publishScreen(
        Actor $agent,
        string $id,
        int $basedOn,
        string $loop = self::CIRCLE,
        string $home = '<p>a</p>',
    ): void {
        $this->publish($agent, $id, $basedOn, [
            $this->index('home', 'loop'),
            [
                'path' => 'screens/home.html',
                'text' => $home,
            ],
            [
                'path' => 'screens/loop.html',
                'text' => $loop,
            ],
        ]);
    }
}
