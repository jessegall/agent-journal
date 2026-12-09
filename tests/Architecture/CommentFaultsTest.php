<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Support\TimeLimits\TimeLimit;

/**
 * The comments check (tools/refactoring/comment-faults.php) refuses a comment that notifies history, narrates the
 * code's steps, holds a forbidden word or runs past three lines, keeps one that only looks alike, and passes the
 * whole project.
 */
final class CommentFaultsTest extends TestCase
{
    public function test_each_rule_refuses_its_sample_and_the_near_misses_pass(): void
    {
        $types = [];

        foreach (self::faultsUnder(['tests/Fixtures/Comments']) as $fault) {
            if (preg_match('/:(\d+)  (\w+)/', $fault, $match) === 1) {
                $types[(int) $match[1]] = $match[2];
            }
        }

        $this->assertSame([12 => 'history', 17 => 'narration', 22 => 'poetry', 27 => 'long'], $types);
    }

    #[TimeLimit(seconds: 5, reason: 'It reads every comment of the project\'s PHP, frontend, Go and shell files.')]
    public function test_every_comment_of_the_project_passes(): void
    {
        $faults = self::faultsUnder([]);

        $this->assertNoResults($faults, implode("\n", $faults));
    }

    /**
     * The comment tool's faults under the paths, read in this process.
     *
     * @param  list<string>  $paths
     * @return list<string>
     */
    private static function faultsUnder(array $paths): array
    {
        require_once base_path('tools/refactoring/comment-faults.php');

        return commentFaultsUnder($paths);
    }
}
