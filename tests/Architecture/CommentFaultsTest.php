<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Symfony\Component\Process\Process;

/**
 * The comments check (tools/refactoring/comment-faults.php) refuses a comment that notifies history, narrates the
 * code's steps, holds a forbidden word or runs past three lines, keeps one that only looks alike, and passes the
 * whole project.
 */
final class CommentFaultsTest extends TestCase
{
    public function test_each_rule_refuses_its_sample_and_the_near_misses_pass(): void
    {
        $validation = new Process(['php', 'tools/refactoring/comment-faults.php', 'tests/Fixtures/Comments'], base_path());
        $validation->run();
        $types = [];

        foreach (explode("\n", trim($validation->getOutput())) as $line) {
            if (preg_match('/:(\d+)  (\w+)/', $line, $match) === 1) {
                $types[(int) $match[1]] = $match[2];
            }
        }

        $this->assertSame([12 => 'history', 17 => 'narration', 22 => 'poetry', 27 => 'long'], $types);
    }

    public function test_every_comment_of_the_project_passes(): void
    {
        $validation = new Process(['php', 'tools/refactoring/comment-faults.php'], base_path());
        $validation->run();

        $this->assertSame(0, $validation->getExitCode(), $validation->getOutput());
    }
}
