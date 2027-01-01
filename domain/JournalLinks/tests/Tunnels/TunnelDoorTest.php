<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Tunnels;

use Domain\JournalLinks\Tunnels\TunnelDoor;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Process\Process;
use Tests\Install\AsksCaddy;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TunnelDoor::class)]
final class TunnelDoorTest extends EngineTestCase
{
    use AsksCaddy;

    private const string CUSTOM_SERVER = '.docker/web/Caddyfile';

    private const string CLUSTER = 'installer/helm/journal/files/Caddyfile';

    /**
     * A request for every handle behind the door.
     */
    private const array BEHIND_THE_DOOR = [
        ['GET', '/view'],
        ['POST', '/view/open'],
        ['GET', '/guest'],
        ['POST', '/guest/watch'],
        ['POST', '/journal-invites/accept'],
        ['POST', '/journal-links/abc/files'],
        ['GET', '/up'],
        ['POST', '/machines/next'],
        ['GET', '/nothing'],
    ];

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
        [$caddy, $app, $seen, $address] = $this->startDoor($file);

        try {
            // A small body, and one large enough that the door first asks the app about its sender.
            foreach ([2, 1_000_000] as $size) {
                foreach (self::BEHIND_THE_DOOR as [$method, $path]) {
                    $sent = $this->sentOn($address, $seen, $method, $path, $size);

                    $this->assertStringNotContainsString('journal_session', $sent, "{$method} {$path} {$size}");

                    // The programs of views and guests get no sign-in of any kind.
                    if (Str::startsWith($path, ['/view', '/guest'])) {
                        $this->assertStringNotContainsString('Authorization', $sent, "{$method} {$path} {$size}");

                        continue;
                    }

                    // Another journal and a connected machine are known by the key they send.
                    if ($path !== '/nothing') {
                        $this->assertStringContainsString("{$method} {$path} ", $sent);
                        $this->assertSame($size > 2, str_contains($sent, 'GET /sender '), "{$path} {$size}");
                    }
                }
            }
        } finally {
            $caddy->stop();
            $app->stop();
            File::deleteDirectory(dirname($seen));
        }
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
     * What reaches anything behind the door for one request that carries a session and a key.
     */
    private function sentOn(string $address, string $seen, string $method, string $path, int $size): string
    {
        File::put($seen, '');

        Http::withHeaders([
            'Host' => 'journal.example',
            'Origin' => 'https://journal.example',
            'Sec-Fetch-Site' => 'same-origin',
            'Sec-Fetch-Mode' => 'same-origin',
            'Sec-Fetch-Dest' => 'empty',
            'Journal-View-Open' => '1',
            'Journal-Guest' => '1',
            'Cookie' => 'journal_session=secret',
            'Authorization' => 'Bearer key',
        ])->withBody(str_repeat('a', $size), 'application/json')->timeout(10)->send($method, "http://{$address}{$path}");

        return File::get($seen);
    }

    /**
     * The door as Caddy reads it from the file, with one program in the place of everything behind it.
     *
     * @return array{Process, Process, string, string}
     */
    private function startDoor(string $file): array
    {
        $folder = sys_get_temp_dir().'/door-'.Str::random(12);
        $seen = "{$folder}/seen";
        $appPort = self::freePort();
        $doorPort = self::freePort();

        File::makeDirectory("{$folder}/tunnel-switch", recursive: true);
        File::put("{$folder}/tunnel-switch/machine-tunnel", 'on');

        $settings = json_decode($this->adaptationOf($file)->output(), flags: JSON_THROW_ON_ERROR);
        $servers = array_values((array) $settings->apps->http->servers);
        $port = ':'.TunnelDoor::PORT;
        $door = array_find($servers, static fn (object $server): bool => in_array($port, $server->listen, true));

        $door->listen = ["127.0.0.1:{$doorPort}"];
        $door->automatic_https = ['disable' => true];
        unset($door->logs);
        self::passTo($door, "127.0.0.1:{$appPort}");

        $written = json_encode([
            'admin' => ['disabled' => true],
            'apps' => ['http' => ['servers' => ['door' => $door]]],
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);

        // The switch of the machines stands in a folder of the server, which the test has a place of its own for.
        File::put("{$folder}/door.json", str_replace('{file./tunnel-switch/', "{file.{$folder}/tunnel-switch/", $written));

        $script = base_path('tests/Fixtures/Install/capture-requests.php');
        $app = new Process([PHP_BINARY, $script, (string) $appPort, $seen], timeout: 60);
        $caddy = new Process(['frankenphp', 'run', '--config', "{$folder}/door.json"], timeout: 60);

        $app->start();
        $caddy->start();

        $this->assertTrue($app->waitUntil(
            static fn (string $type, string $output): bool => str_contains($output, 'listening'),
        ), $app->getErrorOutput());
        $this->assertTrue($caddy->waitUntil(
            static fn (string $type, string $output): bool => str_contains($output, 'serving initial configuration'),
        ), $caddy->getErrorOutput());

        return [$caddy, $app, $seen, "127.0.0.1:{$doorPort}"];
    }

    /**
     * Has every handler that passes a request on pass it to this address.
     */
    private static function passTo(mixed $node, string $address): void
    {
        if (is_object($node) && ($node->handler ?? null) === 'reverse_proxy') {
            $node->upstreams = [['dial' => $address]];
            unset($node->dynamic_upstreams);
        }

        if (is_object($node) || is_array($node)) {
            foreach ($node as $child) {
                self::passTo($child, $address);
            }
        }
    }

    /**
     * A port nothing listens on.
     */
    private static function freePort(): int
    {
        $listener = stream_socket_server('tcp://127.0.0.1:0');
        $address = (string) stream_socket_get_name($listener, false);

        fclose($listener);

        return (int) Str::afterLast($address, ':');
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
