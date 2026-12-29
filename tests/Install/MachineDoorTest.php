<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Covers the door other machines on the network come in by.
 */
#[TestSubject('.docker/web/ConnectCaddyfile')]
final class MachineDoorTest extends EngineTestCase
{
    use AsksCaddy;
    use MatchesCaddyPaths;

    private const string FILE = '.docker/web/ConnectCaddyfile';

    public function test_the_connection_of_a_machine_goes_straight_to_its_service_as_one_from_the_network(): void
    {
        $proxy = $this->proxyTo(self::FILE, 54719, 'connections:54713');

        $this->assertSame('connections:54713', $this->answerOf(self::FILE, 54719, 'GET', '/connect'));
        $this->assertSame('404', $this->answerOf(self::FILE, 54719, 'POST', '/connect'));
        $this->assertSame('404', $this->answerOf(self::FILE, 54719, 'GET', '/machines/service/state'));
        $this->assertSame(['network'], $proxy['headers']['request']['set']['Journal-Door']);
        $this->assertSame(['{http.request.remote.host}'], $proxy['headers']['request']['set']['Journal-Caller']);
        $this->assertSame(300_000_000_000, $proxy['stream_close_delay']);
    }

    public function test_a_machine_reaches_the_journal_and_the_copy_of_a_project(): void
    {
        $read = $this->pathsOf(self::FILE, 'client');
        $written = $this->pathsOf(self::FILE, 'worker');

        $copies = collect(Facades\Route::getRoutes()->getRoutes())
            ->filter(static fn (Route $route): bool => str_starts_with($route->uri(), 'projects/bundles'));

        $this->assertNotEmpty($copies);
        $this->assertTrue($this->isNamedIn($read, '/up'));

        foreach ($copies as $route) {
            $address = $this->addressOf($route);
            $paths = in_array('GET', $route->methods(), true) ? $read : $written;

            $this->assertTrue($this->isNamedIn($paths, $address), "The door refuses {$address}.");
        }
    }
}
