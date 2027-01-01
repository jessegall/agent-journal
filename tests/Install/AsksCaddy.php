<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

/**
 * Sends a request through the routes of a Caddy settings file in the order Caddy itself puts them.
 */
trait AsksCaddy
{
    private const string OWN_NAME = 'journal.example';

    /**
     * @var array<string, array<string, array<string, mixed>>>
     */
    private array $adapted = [];

    /**
     * What answers the request at the door on the port, or through the check it passes on the way: the address it is
     * passed on to, or the status the door answers by itself.
     *
     * @param  string  $file
     * @param  int  $port
     * @param  string  $method
     * @param  string  $path
     * @param  array<string, string>  $headers
     * @return string
     */
    private function answerOf(string $file, int $port, string $method, string $path, array $headers = []): string
    {
        $request = [
            'method' => $method,
            'path' => $path,
            'headers' => $headers,
        ];

        return $this->walk($this->routesOf($file, $port), $request) ?? '404';
    }

    /**
     * What the door on the port answers when passing the request on failed with the status.
     *
     * @param  string  $file
     * @param  int  $port
     * @param  string  $path
     * @param  int  $status
     * @return string
     */
    private function failedAnswerOf(string $file, int $port, string $path, int $status): string
    {
        $request = [
            'method' => 'GET',
            'path' => $path,
            'headers' => [],
            'failed' => (string) $status,
        ];

        foreach ($this->serversOf($file) as $server) {
            if (array_any($server['listen'], static fn (string $address): bool => str_ends_with($address, ":{$port}"))) {
                return $this->walk($server['errors']['routes'] ?? [], $request) ?? (string) $status;
            }
        }

        $this->fail("{$file} opens no door on port {$port}.");
    }

    /**
     * The handler that passes the request on to the address, as Caddy reads it.
     *
     * @param  string  $file
     * @param  int  $port
     * @param  string  $upstream
     * @return array<string, mixed>
     */
    private function proxyTo(string $file, int $port, string $upstream): array
    {
        return $this->proxiesTo($file, $port, $upstream)[0] ?? [];
    }

    /**
     * Every handler that passes requests on to the address, in the order Caddy tries them.
     *
     * @param  string  $file
     * @param  int  $port
     * @param  string  $upstream
     * @return list<array<string, mixed>>
     */
    private function proxiesTo(string $file, int $port, string $upstream): array
    {
        $found = [];

        $this->collectProxies($this->routesOf($file, $port), $upstream, $found);

        return $found;
    }

    /**
     * @param  array<int|string, mixed>  $node
     * @param  string  $upstream
     * @param  list<array<string, mixed>>  $found
     * @return void
     */
    private function collectProxies(array $node, string $upstream, array &$found): void
    {
        if (($node['handler'] ?? null) === 'reverse_proxy' && ($node['upstreams'][0]['dial'] ?? null) === $upstream) {
            $found[] = $node;
        }

        foreach ($node as $child) {
            if (is_array($child)) {
                $this->collectProxies($child, $upstream, $found);
            }
        }
    }

    /**
     * The ports the doors of the file listen on.
     *
     * @param  string  $file
     * @return list<int>
     */
    private function portsOf(string $file): array
    {
        $ports = [];

        foreach ($this->serversOf($file) as $server) {
            foreach ($server['listen'] as $address) {
                $ports[] = (int) Str::afterLast($address, ':');
            }
        }

        return $ports;
    }

    /**
     * @param  string  $file
     * @param  int  $port
     * @return list<array<string, mixed>>
     */
    private function routesOf(string $file, int $port): array
    {
        foreach ($this->serversOf($file) as $server) {
            if (array_any($server['listen'], static fn (string $address): bool => str_ends_with($address, ":{$port}"))) {
                return $server['routes'];
            }
        }

        $this->fail("{$file} opens no door on port {$port}.");
    }

    /**
     * @param  string  $file
     * @return array<string, array<string, mixed>>
     */
    private function serversOf(string $file): array
    {
        return $this->adapted[$file] ??= $this->adaptedServersOf($file);
    }

    /**
     * @param  string  $file
     * @return array<string, array<string, mixed>>
     */
    private function adaptedServersOf(string $file): array
    {
        $adapted = $this->adaptationOf($file);

        $this->assertTrue($adapted->successful(), $adapted->errorOutput());

        $settings = json_decode($adapted->output(), true, flags: JSON_THROW_ON_ERROR);

        return $settings['apps']['http']['servers'];
    }

    /**
     * @param  list<array<string, mixed>>  $routes
     * @param  array{method: string, path: string, headers: array<string, string>, failed?: string}  $request
     * @return string|null
     */
    private function walk(array $routes, array $request): string|null
    {
        foreach ($routes as $route) {
            if (! $this->isFor($route['match'] ?? [], $request)) {
                continue;
            }

            foreach ($route['handle'] ?? [] as $handler) {
                $answer = match ($handler['handler']) {
                    'subroute' => $this->walk($handler['routes'], $request),
                    'static_response' => (string) ($handler['status_code'] ?? 200),
                    'error' => (string) ($handler['status_code'] ?? 500),
                    'reverse_proxy' => $handler['upstreams'][0]['dial'] ?? 'the app',
                    default => null,
                };

                if ($answer !== null) {
                    return $answer;
                }
            }
        }

        return null;
    }

    /**
     * Whether one of the matcher sets takes the request. A matcher this cannot judge takes it.
     *
     * @param  list<array<string, mixed>>  $sets
     * @param  array{method: string, path: string, headers: array<string, string>, failed?: string}  $request
     * @return bool
     */
    private function isFor(array $sets, array $request): bool
    {
        if ($sets === []) {
            return true;
        }

        return array_any($sets, fn (array $set): bool => array_all(
            $set,
            fn (mixed $value, string $matcher): bool => $this->isTakenBy($matcher, $value, $request),
        ));
    }

    /**
     * @param  string  $matcher
     * @param  mixed  $value
     * @param  array{method: string, path: string, headers: array<string, string>, failed?: string}  $request
     * @return bool
     */
    private function isTakenBy(string $matcher, mixed $value, array $request): bool
    {
        return match ($matcher) {
            'path' => Str::is($value, $request['path']),
            'method' => in_array($request['method'], $value, true),
            'expression' => Str::contains(Str::after(is_array($value) ? $value['expr'] : $value, ' in '), $request['failed'] ?? ''),
            'not' => ! $this->isFor($value, $request),
            'header' => array_all(
                $value,
                static fn (array|null $wanted, string $name): bool => isset($request['headers'][$name])
                    && Str::is($wanted ?? '*', $request['headers'][$name]),
            ),
            'host' => in_array($request['headers']['Host'] ?? self::OWN_NAME, $value, true),
            'header_regexp' => array_all(
                $value,
                static fn (array $wanted, string $name): bool => preg_match(
                    "~{$wanted['pattern']}~",
                    $request['headers'][$name] ?? self::OWN_NAME,
                ) === 1,
            ),
            // The only settings these doors keep in a variable are their switches, which stand on.
            'vars' => in_array('on', array_merge(...array_values($value)), true),
            default => true,
        };
    }

    /**
     * What Caddy makes of the file, with the settings every one of the journal's files needs.
     */
    private function adaptationOf(string $file): ProcessResult
    {
        $settings = [
            'JOURNAL_SITE' => self::OWN_NAME.':54443',
            'JOURNAL_HOST' => self::OWN_NAME,
            'JOURNAL_REDIRECTED_SCHEME' => 'http',
            'JOURNAL_ARTIFACT_VIEWER_RULES' => base_path('.docker/web/ArtifactViewCaddyfile'),
            'JOURNAL_GUEST_RULES' => base_path('.docker/web/GuestChatCaddyfile'),
            'CADDY_SERVER_ADMIN_HOST' => 'localhost',
            'CADDY_SERVER_ADMIN_PORT' => '2019',
            'CADDY_SERVER_SERVER_NAME' => ':8000',
            'CADDY_SERVER_LOGGER' => 'json',
            'CADDY_SERVER_LOG_LEVEL' => 'info',
            'APP_PUBLIC_PATH' => base_path('public'),
        ];

        return Process::env($settings)
            ->run(['frankenphp', 'adapt', '--config', base_path($file), '--adapter', 'caddyfile']);
    }
}
