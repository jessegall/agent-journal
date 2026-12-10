<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\RestoredScopeScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * A scope set on another object is undone by that object: no method sets a value on a holder, runs work and restores
 * the holder in a finally itself; the holder's within(value, work) does it (user 34048, 34052).
 */
#[TimeLimit(seconds: 15, reason: 'It parses the project files it judges.')]
final class RestoredScopeTest extends TestCase
{
    private const string HOW_TO_FIX = 'Give the holder within(value, work) and call it instead of setting and restoring it:';

    /**
     * The holders whose within() is where the scope is set and restored, each with what it owns.
     */
    private const array OWNERS = [
        'app/Support/ContainerScope.php' => 'the container\'s instances and bindings for one piece of work',
        'app/Bus/AdvisoryLock.php' => 'the session\'s lock wait limit while it waits for a session lock',
    ];

    public function test_no_code_sets_and_restores_a_holder_by_hand(): void
    {
        $folders = ['app', ...array_map(
            fn (string $folder) => substr($folder, strlen(base_path()) + 1),
            DomainFileReader::domainCode(),
        )];

        $this->assertNoResults($this->restoredIn($folders), self::HOW_TO_FIX);
    }

    public function test_a_holder_set_and_restored_by_hand_is_found(): void
    {
        $this->assertSame(
            ['tests/Fixtures/Scopes/RestoresByHand.php:25'],
            self::locationsOf($this->restoredIn(['tests/Fixtures/Scopes'])),
        );
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function restoredIn(array $folders): array
    {
        $found = [];

        foreach (ArchitectureTester::findingsInFolders(RestoredScopeScan::class, array_map(base_path(...), $folders)) as $path => $locations) {
            $file = substr($path, strlen(base_path()) + 1);

            if (array_key_exists($file, self::OWNERS)) {
                continue;
            }

            foreach ($locations as $location) {
                $found[] = substr($path, strlen(base_path()) + 1).":{$location['line']} restores {$location['receiver']}";
            }
        }

        sort($found);

        return $found;
    }
}
