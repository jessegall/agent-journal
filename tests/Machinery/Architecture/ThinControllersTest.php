<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\ThinControllerScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * A controller action reads its resolvers and request, runs at most one command and answers; any decision or second
 * step is part of a command.
 */
final class ThinControllersTest extends TestCase
{
    #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
    public function test_no_controller_action_decides_or_runs_two_commands(): void
    {
        $this->assertNoResults($this->projectFaults(), 'Move the decision into a command or a resolver: ');
    }

    public function test_a_deciding_action_and_one_running_two_commands_are_listed(): void
    {
        $faults = $this->faultsIn([base_path('tests/Fixtures/ThinControllers')]);
        $locations = array_map(fn (string $fault) => explode("\t", $fault)[0], $faults);

        $this->assertSame([
            'tests/Fixtures/ThinControllers/Http/Controllers/NoteController.php:21',
            'tests/Fixtures/ThinControllers/Http/Controllers/NoteController.php:31',
        ], $locations);
    }

    /**
     * Each controller action in app and the domains that decides or runs two commands, as path::method.
     *
     * @return list<string>
     */
    private function projectFaults(): array
    {
        $folders = [base_path('app'), ...DomainFileReader::domainCode()];
        $actions = array_map(fn (string $fault) => explode("\t", $fault)[1], $this->faultsIn($folders));

        return array_values(array_unique($actions));
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function faultsIn(array $folders): array
    {
        $faults = [];

        foreach (ArchitectureTester::findingsInFolders(ThinControllerScan::class, $folders) as $path => $results) {
            $file = str_replace(base_path().'/', '', $path);

            foreach ($results as $result) {
                $faults[] = "{$file}:{$result['line']}\t{$file}::{$result['method']}\t{$result['fault']}";
            }
        }

        sort($faults);

        return $faults;
    }
}
