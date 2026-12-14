<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Terminals\TerminalBundle;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades;

#[Tests(TerminalBundle::class)]
final class TerminalBundleTest extends EngineTestCase
{
    private const array SCRIPT_FOLDERS = [
        'resources/terminal',
        'resources/terminal-programs',
        'app/Drivers',
    ];

    private const int CURL_REACH = 5;

    public function test_every_address_a_terminal_or_hook_script_calls_has_a_route(): void
    {
        $addresses = $this->calledAddresses();
        $patterns = array_map($this->patternOf(...), Facades\Route::getRoutes()->getRoutes());

        $this->assertContains('terminal/sessions', $addresses);
        $this->assertContains('hooks/x', $addresses);

        foreach ($addresses as $address) {
            $this->assertTrue($this->hasRoute($patterns, $address), "No route for {$address}");
        }
    }

    /**
     * The paths the scripts send requests to, with each shell variable in a path written as x.
     *
     * @return list<string>
     */
    private function calledAddresses(): array
    {
        $addresses = [];

        foreach (self::SCRIPT_FOLDERS as $folder) {
            foreach (Facades\File::allFiles(base_path($folder)) as $file) {
                if ($file->getExtension() === 'sh') {
                    array_push($addresses, ...$this->addressesIn($file->getContents()));
                }
            }
        }

        return array_values(array_unique($addresses));
    }

    /**
     * The paths one script calls: those on the journal's origin, and those on its first argument that follow a curl.
     *
     * @param  string  $script
     * @return list<string>
     */
    private function addressesIn(string $script): array
    {
        $addresses = [];
        $lastCurl = -self::CURL_REACH - 1;

        foreach (explode("\n", $script) as $index => $line) {
            if (str_contains($line, 'curl')) {
                $lastCurl = $index;
            }

            preg_match_all('~"\$\{?(origin|1)\}?/([a-z][a-z0-9/$_{}-]*)"~', $line, $found, PREG_SET_ORDER);

            foreach ($found as [, $variable, $path]) {
                if ($variable === 'origin' || $index - $lastCurl <= self::CURL_REACH) {
                    $addresses[] = (string) preg_replace('~\$\{?\w+\}?~', 'x', $path);
                }
            }
        }

        return $addresses;
    }

    /**
     * The expression a path must match to reach the route.
     */
    private function patternOf(Route $route): string
    {
        $segments = array_map($this->segmentPattern(...), explode('/', $route->uri()));

        return '~^'.implode('/', $segments).'$~';
    }

    /**
     * The expression for one segment of a route's path.
     */
    private function segmentPattern(string $segment): string
    {
        if (preg_match('~^\{.*\}$~', $segment) === 1) {
            return '[^/]+';
        }

        return preg_quote($segment, '~');
    }

    /**
     * Whether one of the routes takes the path.
     *
     * @param  list<string>  $patterns
     * @param  string  $address
     * @return bool
     */
    private function hasRoute(array $patterns, string $address): bool
    {
        return array_any($patterns, fn (string $pattern): bool => preg_match($pattern, $address) === 1);
    }
}
