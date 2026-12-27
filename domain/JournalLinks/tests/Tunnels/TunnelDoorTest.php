<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Tunnels;

use Domain\JournalLinks\Tunnels\TunnelDoor;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TunnelDoor::class)]
final class TunnelDoorTest extends EngineTestCase
{
    private const string CUSTOM_SERVER = '.docker/web/Caddyfile';

    private const string CLUSTER = 'installer/helm/journal/files/Caddyfile';

    #[TestWith([self::CLUSTER])]
    #[TestWith([self::CUSTOM_SERVER])]
    public function test_the_door_offers_the_addresses_another_journal_calls_and_no_other(string $file): void
    {
        $door = self::doorIn($file);

        $this->assertSame(['/journal-invites/*', '/journal-links/*'], self::offeredBy($door));

        $this->assertMatchesRegularExpression('/^\s*respond (@other )?404$/m', $door);
    }

    #[TestWith([self::CLUSTER])]
    #[TestWith([self::CUSTOM_SERVER])]
    public function test_nobody_is_signed_in_behind_the_door(string $file): void
    {
        $this->assertStringContainsString('request_header -Cookie', self::doorIn($file));
    }

    public function test_every_address_the_door_reaches_is_one_of_this_domain(): void
    {
        $routes = $this->app->make(Router::class)->getRoutes()->getRoutes();
        $offered = self::offeredBy(self::doorIn(self::CUSTOM_SERVER));

        $reached = array_filter($routes, static fn (Route $route): bool => Str::is($offered, "/{$route->uri()}"));

        $this->assertNotEmpty($reached);

        foreach ($reached as $route) {
            $this->assertStringStartsWith('Domain\JournalLinks\\', $route->getActionName());
        }
    }

    public function test_the_door_reaches_what_another_journal_calls(): void
    {
        $offered = self::offeredBy(self::doorIn(self::CUSTOM_SERVER));

        $calls = [
            route('journal-invites.show', 'code', absolute: false),
            route('journal-invites.accept', absolute: false),
            route('journal-invites.preview', absolute: false),
            route('journal-links.exchange', 'link', absolute: false),
        ];

        foreach ($calls as $address) {
            $this->assertTrue(Str::is($offered, $address), $address);
        }

        $this->assertFalse(Str::is($offered, route('login', absolute: false)));
    }

    /**
     * The lines of the door in the settings of a front door.
     */
    private static function doorIn(string $file): string
    {
        return Str::match('/^:'.TunnelDoor::PORT.' \{\n(.+?)^\}/ms', File::get(base_path($file)));
    }

    /**
     * The addresses the door lets through.
     *
     * @param  string  $door
     * @return list<string>
     */
    private static function offeredBy(string $door): array
    {
        return explode(' ', Str::match('/^\s*@(?:other not|shared) path (.+)$/m', $door));
    }
}
