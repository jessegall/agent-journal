<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\HookMethodNameScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * Every hook method of a state is named on and the exact name of the input it takes, onSessionStarted for
 * SessionStarted, and every input names and calls that same method.
 */
#[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
final class HookMethodNamesTest extends TestCase
{
    private const string HOW_TO_FIX = "Name each hook method on and the input it takes:\n";

    private const string FIXTURES = 'tests/Fixtures/HookMethodNames';

    public function test_every_hook_method_is_named_after_its_input(): void
    {
        $this->assertNoResults($this->misnamedIn([app_path(), ...DomainFileReader::domainCode()]), self::HOW_TO_FIX);
    }

    public function test_a_hook_method_named_otherwise_is_found(): void
    {
        $this->assertSame(
            [self::FIXTURES.'/MisnamedState.php:17:onCompaction:onContextCompacted'],
            $this->misnamedIn([base_path(self::FIXTURES)]),
        );
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function misnamedIn(array $folders): array
    {
        $misnamed = [];

        foreach (ArchitectureTester::findingsInFolders(HookMethodNameScan::class, $folders) as $path => $names) {
            foreach ($names as $name) {
                $misnamed[] = sprintf(
                    '%s:%d:%s:%s',
                    substr($path, strlen(base_path()) + 1),
                    $name['line'],
                    $name['name'],
                    $name['expected'],
                );
            }
        }

        return $misnamed;
    }
}
