<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\ThinControllerScan;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A controller action reads its resolvers and request, runs at most one command and answers; any decision or second
 * step is part of a command (owner 52586).
 */
final class ThinControllersTest extends TestCase
{
    private const string BASELINE = 'tests/Architecture/Support/thin-controllers-baseline.txt';

    #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
    public function test_no_controller_action_outside_the_baseline_decides_or_runs_two_commands(): void
    {
        $new = array_diff($this->projectFaults(), $this->baseline());

        $this->assertNoResults(array_values($new), 'Move the decision into a command or a resolver: ');
    }

    public function test_the_baseline_only_shrinks(): void
    {
        $stale = array_diff($this->baseline(), $this->projectFaults());

        $this->assertNoResults(array_values($stale), 'Remove the line from the baseline: ');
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
        $folders = [base_path('app'), ...glob(base_path('domain/*/src'), GLOB_ONLYDIR) ?: []];
        $actions = array_map(fn (string $fault) => explode("\t", $fault)[1], $this->faultsIn($folders));

        return array_values(array_unique($actions));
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
        $faults = [];

        foreach (ScanCache::findingsInFolders(new ThinControllerScan(), $folders) as $path => $results) {
            $file = str_replace(base_path().'/', '', $path);

            foreach ($results as $result) {
                $faults[] = "{$file}:{$result['line']}\t{$file}::{$result['method']}\t{$result['fault']}";
            }
        }

        sort($faults);

        return $faults;
    }
}
