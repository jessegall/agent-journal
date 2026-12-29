<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Covers the door that opens the journal under its name on the network.
 */
#[TestSubject('.docker/web/NetworkCaddyfile')]
final class NetworkDoorTest extends EngineTestCase
{
    use AsksCaddy;
    use MatchesCaddyPaths;

    private const string FILE = '.docker/web/NetworkCaddyfile';

    public function test_no_machine_connects_under_the_name_on_the_home_network(): void
    {
        $name = ['Host' => 'journal.local'];

        $this->assertSame('404', $this->answerOf(self::FILE, 443, 'GET', '/connect', $name));
        $this->assertSame('404', $this->answerOf(self::FILE, 443, 'GET', '/machines/service/state', $name));
        $this->assertSame('web:54700', $this->answerOf(self::FILE, 443, 'GET', '/login', $name));
    }

    public function test_the_first_setup_stays_closed_and_a_signed_in_user_adds_a_project(): void
    {
        $refused = $this->pathsOf(self::FILE, 'programs');

        $setup = collect(Facades\Route::getRoutes()->getRoutes())
            ->filter(static fn (Route $route): bool => Str::is(['setup', 'setup/*'], $route->uri()));

        $this->assertNotEmpty($setup);

        foreach ($setup as $route) {
            $address = $this->addressOf($route);
            $isForUsers = in_array('auth', $route->gatherMiddleware(), true)
                && ! in_array('auth', $route->excludedMiddleware(), true);

            $this->assertSame(! $isForUsers, $this->isNamedIn($refused, $address), $address);
        }
    }
}
