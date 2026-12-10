<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\ForwardingConstantScan;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * No class constant only repeats another class's constant: callers name the original.
 */
#[TimeLimit(seconds: 15, reason: 'It parses the project files it judges.')]
final class ForwardingConstantTest extends TestCase
{
    private const string HOW_TO_FIX = 'Remove each of these constants and let its callers name the constant it repeats:';

    private const string FIXTURES = 'tests/Fixtures/ForwardingConstants';

    public function test_no_class_constant_repeats_another_class_constant(): void
    {
        $this->assertNoResults($this->forwardingConstantsIn(['app', 'domain']), self::HOW_TO_FIX);
    }

    public function test_a_constant_that_repeats_another_class_constant_is_found(): void
    {
        $this->assertSame(
            [$this->findingOf('tests/Fixtures/ForwardingConstants/DemoController.php', 12, 'PAGE')],
            $this->forwardingConstantsIn([self::FIXTURES]),
        );
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function forwardingConstantsIn(array $folders): array
    {
        $found = [];
        $folderPaths = array_map(base_path(...), $folders);

        foreach (ArchitectureTester::findingsInFolders(ForwardingConstantScan::class, $folderPaths) as $path => $constants) {
            $file = substr($path, strlen(base_path()) + 1);

            foreach ($constants as $constant) {
                $found[] = $this->findingOf($file, $constant['line'], $constant['name']);
            }
        }

        sort($found);

        return $found;
    }

    private function findingOf(string $file, int $line, string $name): string
    {
        return "{$file}:{$line} {$name}";
    }
}
