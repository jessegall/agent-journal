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
    use MatchesCaddyPaths;

    private const string FILE = '.docker/web/ConnectCaddyfile';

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
