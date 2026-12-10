<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\CommentProse;
use Tests\Architecture\TestCase;
use Tests\Architecture\Validators\Wording\CommentValidator;
use Tests\Architecture\Validators\Wording\ScriptCommentValidator;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

/**
 * The comments check (CommentValidator for PHP, ScriptCommentValidator for the other languages) refuses a comment that
 * notifies history, narrates the code's steps, holds a forbidden word or runs past three lines, keeps one that only
 * looks alike, and passes the whole project.
 */
final class CommentFaultsTest extends TestCase
{
    private const array PROJECT_FOLDERS = [
        'app',
        'domain',
        'tests',
        'database',
        'config',
        'routes',
        'bootstrap',
        'resources/js',
        'tools',
        'scripts',
        '.docker',
        'bin',
    ];

    public function test_each_rule_refuses_its_sample_and_the_near_misses_pass(): void
    {
        $types = [];

        foreach (self::faultsUnder([CommentProse::SAMPLES]) as $fault) {
            if (preg_match('/:(\d+)\t(\w+)/', $fault, $match) === 1) {
                $types[(int) $match[1]] = $match[2];
            }
        }

        $this->assertSame([12 => 'history', 17 => 'narration', 22 => 'poetry', 27 => 'long'], $types);
    }

    #[TimeLimit(seconds: 5, reason: 'It reads every comment of the project\'s PHP, frontend, Go and shell files.')]
    public function test_every_comment_of_the_project_passes(): void
    {
        $faults = self::faultsUnder(self::PROJECT_FOLDERS);

        $this->assertNoResults(implode("\n", $faults), ArchitectureTester::messageOf(CommentValidator::class));
    }

    /**
     * Every comment fault under the paths from the project, each as "path:line<TAB>why"; the check's own samples are
     * judged only when named.
     *
     * @param  list<string>  $paths
     * @return list<string>
     */
    private static function faultsUnder(array $paths): array
    {
        $existing = array_values(array_filter($paths, static fn (string $path) => file_exists(base_path($path))));
        $php = self::validatorFaults(CommentValidator::class, ...$existing);
        $folders = array_map(base_path(...), $existing);
        $scripts = self::faultLines(self::relative(ArchitectureTester::findingsInFolders(ScriptCommentValidator::class, $folders)));
        $faults = array_filter(explode("\n", $php."\n".$scripts));

        if (in_array(CommentProse::SAMPLES, $paths, true)) {
            return array_values($faults);
        }

        return array_values(array_filter($faults, self::isNoSample(...)));
    }

    private static function isNoSample(string $fault): bool
    {
        return ! str_starts_with($fault, CommentProse::SAMPLES);
    }

    /**
     * @param  array<string, list<mixed>>  $findings
     * @return array<string, list<mixed>>
     */
    private static function relative(array $findings): array
    {
        $paths = array_map(static fn (string $path) => substr($path, strlen(base_path()) + 1), array_keys($findings));

        return array_combine($paths, array_values($findings));
    }
}
