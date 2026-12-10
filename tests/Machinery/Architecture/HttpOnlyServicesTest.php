<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\HttpOnlyServiceScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * A service outside the HTTP code that only HTTP code uses is HTTP code: it becomes a resolver in the HTTP folder.
 * A class outside it never answers with an HTTP response.
 */
final class HttpOnlyServicesTest extends TestCase
{
    private const string REMOVE_INTERFACE = 'Consider removing the interface and use the implementation directly.';

    private const string NOT_SERVICES = '/\\\\(Data|Dtos|Resources|Models|Enums|Exceptions|Commands|Events|Listeners|Providers|Attributes|Mcp|Console|States|Jobs|Facades|Pipelines|Resolvers)\\\\|(Data|Dto|Resource|Exception|Command|Handler|Event|Listener|Provider|Tool|Policy|Domain|Pipeline)$/';

    #[TimeLimit(seconds: 20, reason: 'It parses every PHP file of app and the domains.')]
    public function test_no_service_outside_http_is_used_only_by_http_code(): void
    {
        $this->assertNoResults($this->projectFaults(), 'Make it a resolver in the HTTP code: ');
    }

    public function test_a_response_outside_http_and_a_service_only_http_uses_are_listed(): void
    {
        $faults = $this->faultsIn([base_path('tests/Fixtures/HttpOnlyServices')]);
        $locations = array_map(fn (string $fault) => explode("\t", $fault)[0], $faults);

        $this->assertSame([
            'tests/Fixtures/HttpOnlyServices/Contracts/ListedTitle.php:7',
            'tests/Fixtures/HttpOnlyServices/Support/ListedTitle.php:9',
            'tests/Fixtures/HttpOnlyServices/Support/NoteOpener.php:12',
            'tests/Fixtures/HttpOnlyServices/Support/NoteOpener.php:20',
        ], $locations);

        $this->assertStringContainsString(
            self::REMOVE_INTERFACE,
            $faults[0],
        );
    }

    /**
     * @return list<string>
     */
    private function projectFaults(): array
    {
        $folders = [
            base_path('app'),
            base_path('database'),
            ...DomainFileReader::domainCode(),
            ...DomainFileReader::domainFolders('database'),
        ];

        return $this->faultsIn($folders);
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function faultsIn(array $folders): array
    {
        $declared = [];
        $users = [];
        $implementations = [];

        foreach (ArchitectureTester::findingsInFolders(HttpOnlyServiceScan::class, $folders) as $path => $results) {
            $file = str_replace(base_path().'/', '', $path);

            foreach ($results as $result) {
                $class = $result['class'];

                if ($result['kind'] === 'names') {
                    if (! $result['isWiring']) {
                        $users[$class][$file] = $result['isHttp'];
                    }

                    continue;
                }

                $declared[$class] = [...$result, 'file' => $file];

                foreach ($result['contracts'] as $contract) {
                    $implementations[$contract][] = $class;
                }
            }
        }

        $faults = [];

        foreach ($declared as $class => $declaration) {
            $classUsers = $users[$class] ?? [];

            foreach ($declaration['contracts'] as $contract) {
                $classUsers = array_replace($classUsers, $users[$contract] ?? []);
            }

            $count = count($implementations[$class] ?? []);
            $fault = $this->faultOf($class, $declaration, $classUsers, $count);

            if ($fault !== null) {
                $faults[] = "{$declaration['file']}:{$declaration['line']}\t{$class}: {$fault}";
            }
        }

        sort($faults);

        return $faults;
    }

    /**
     * @param  array{kind: string, isHttp: bool, returnsResponse: bool, file: string}  $declaration
     * @param  array<string, bool>  $users  each file that names the class, with whether it is HTTP code
     */
    private function faultOf(string $class, array $declaration, array $users, int $implementations): string|null
    {
        if ($declaration['isHttp'] || preg_match(self::NOT_SERVICES, $class) === 1) {
            return null;
        }

        if ($declaration['returnsResponse']) {
            return 'answers with an HTTP response';
        }

        unset($users[$declaration['file']]);

        if ($users === [] || in_array(false, $users, true)) {
            return null;
        }

        if ($declaration['kind'] === 'interface' && ($implementations === 1 || count($users) === 1)) {
            return 'only HTTP code uses it. '.self::REMOVE_INTERFACE;
        }

        return 'only HTTP code uses it';
    }
}
