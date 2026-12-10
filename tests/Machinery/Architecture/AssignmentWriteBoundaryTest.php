<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\AssignmentWriteScan;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * An assignment's holder and record are written only by its model, and no state reaches Assignments. The commands
 * that allocate, delegate and take a task change it through the model's own transitions.
 */
#[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
final class AssignmentWriteBoundaryTest extends TestCase
{
    /**
     * The files that may write the fields: the assignment models.
     */
    private const array WRITERS = ['app/Records/Models/AssignmentRecord.php'];

    private const string FIXTURES = 'tests/Fixtures/Assignments/WriteBoundary';

    public function test_only_the_assignment_model_writes_holders(): void
    {
        $this->assertNoResults($this->writesIn(['app', 'domain']));
    }

    public function test_a_listener_writing_a_holder_and_a_state_reaching_a_writer_are_named(): void
    {
        $this->assertSame([
            self::FIXTURES.'/AssignsFromAState.php:15',
            self::FIXTURES.'/MovesTheHolder.php:17',
        ], self::locationsOf($this->writesIn([self::FIXTURES])));
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function writesIn(array $folders): array
    {
        $found = [];

        foreach (ArchitectureTester::findingsInFolders(AssignmentWriteScan::class, array_map(base_path(...), $folders)) as $path => $writes) {
            $file = substr($path, strlen(base_path()) + 1);

            if (str_contains($file, '/tests/')) {
                continue;
            }

            if (in_array($file, self::WRITERS, true)) {
                continue;
            }

            foreach ($writes as $write) {
                [$line, $what] = explode(' ', $write, 2);
                $found[] = "{$file}:{$line} {$what}";
            }
        }

        sort($found);

        return $found;
    }
}
