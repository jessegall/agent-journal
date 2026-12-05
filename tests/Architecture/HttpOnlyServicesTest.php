<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\HttpOnlyServiceScan;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A service outside the HTTP code that only HTTP code uses is HTTP code: it becomes a resolver in the HTTP folder.
 * A class outside it never answers with an HTTP response (owner 52555, 52586).
 */
final class HttpOnlyServicesTest extends TestCase
{
    private const string NOT_SERVICES = '/\\\\(Data|Dtos|Resources|Models|Enums|Exceptions|Commands|Events|Listeners|Providers|Contracts|Attributes|Mcp|Console|States|Jobs|Facades)\\\\|(Data|Dto|Resource|Exception|Command|Handler|Event|Listener|Provider|Tool|Policy|Domain)$/';

    private const string BASELINE = 'tests/Architecture/Support/http-only-services-baseline.txt';

    #[TimeLimit(seconds: 20, reason: 'It parses every PHP file of app and the domains.')]
    public function test_no_service_outside_http_is_used_only_by_http_code(): void
    {
        $new = array_filter($this->projectFaults(), fn (string $fault) => ! in_array($this->classOf($fault), $this->baseline(), true));

        $this->assertNoResults(array_values($new), 'Make it a resolver in the HTTP code: ');
    }

    public function test_the_baseline_only_shrinks(): void
    {
        $offenders = array_map($this->classOf(...), $this->projectFaults());

        $this->assertNoResults(array_values(array_diff($this->baseline(), $offenders)), 'Remove the line from the baseline: ');
    }

    public function test_a_response_outside_http_and_a_service_only_http_uses_are_listed(): void
    {
        $faults = $this->faultsIn([base_path('tests/Fixtures/HttpOnlyServices')]);
        $locations = array_map(fn (string $fault) => explode("\t", $fault)[0], $faults);

        $this->assertSame([
            'tests/Fixtures/HttpOnlyServices/Support/NoteOpener.php:12',
            'tests/Fixtures/HttpOnlyServices/Support/NoteOpener.php:20',
        ], $locations);
    }

    /**
     * @return list<string>
     */
    private function projectFaults(): array
    {
        $folders = [base_path('app'), ...glob(base_path('domain/*/src'), GLOB_ONLYDIR) ?: []];

        return $this->faultsIn($folders);
    }

    private function classOf(string $fault): string
    {
        return explode(':', explode("\t", $fault)[1])[0];
    }

    /**
     * @return list<string>
     */
    private function baseline(): array
    {
        $lines = file(base_path(self::BASELINE), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];

        return array_values(array_filter($lines, fn (string $line) => ! str_starts_with($line, '#')));
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function faultsIn(array $folders): array
    {
        $declared = [];
        $users = [];

        foreach (ScanCache::findingsInFolders(new HttpOnlyServiceScan(), $folders) as $path => $results) {
            $file = str_replace(base_path().'/', '', $path);

            foreach ($results as $result) {
                if ($result['kind'] === 'declares') {
                    $declared[$result['class']] = [...$result, 'file' => $file];
                } else {
                    $users[$result['class']][$file] = $result['isHttp'];
                }
            }
        }

        $faults = [];

        foreach ($declared as $class => $declaration) {
            $fault = $this->faultOf($class, $declaration, $users[$class] ?? []);

            if ($fault !== null) {
                $faults[] = "{$declaration['file']}:{$declaration['line']}\t{$class}: {$fault}";
            }
        }

        sort($faults);

        return $faults;
    }

    /**
     * @param  array{isHttp: bool, returnsResponse: bool, file: string}  $declaration
     * @param  array<string, bool>  $users  each file that names the class, with whether it is HTTP code
     */
    private function faultOf(string $class, array $declaration, array $users): string|null
    {
        if ($declaration['isHttp'] || preg_match(self::NOT_SERVICES, $class) === 1) {
            return null;
        }

        if ($declaration['returnsResponse']) {
            return 'answers with an HTTP response';
        }

        unset($users[$declaration['file']]);
        $isHttpOnly = $users !== [] && ! in_array(false, $users, true);

        return $isHttpOnly ? 'only HTTP code uses it' : null;
    }
}
