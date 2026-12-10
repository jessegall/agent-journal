<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\UntypedConstantScan;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * Every class constant declares its type: `public const string NAME = 'x';`, never `const NAME`.
 */
#[TimeLimit(seconds: 15, reason: 'It parses the project files it judges.')]
final class TypedClassConstantTest extends TestCase
{
    private const string HOW_TO_FIX = 'Write each of these constants with its type, as const <type> NAME:';

    private const string FIXTURES = 'tests/Fixtures/ClassConstants';

    public function test_every_class_constant_declares_its_type(): void
    {
        $found = $this->untypedConstantsIn(['app', 'domain', 'config', 'database', 'routes', 'tests/Architecture', 'tests/Fixtures']);
        $outsideFixtures = array_filter($found, fn (string $result) => ! str_starts_with($result, self::FIXTURES.'/'));

        $this->assertNoResults(array_values($outsideFixtures), self::HOW_TO_FIX);
    }

    public function test_a_constant_without_its_type_is_found(): void
    {
        $this->assertSame(
            ['tests/Fixtures/ClassConstants/UntypedLimit.php:14'],
            self::locationsOf($this->untypedConstantsIn([self::FIXTURES])),
        );
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function untypedConstantsIn(array $folders): array
    {
        $found = [];

        foreach (ArchitectureTester::findingsInFolders(UntypedConstantScan::class, array_map(base_path(...), $folders)) as $path => $constants) {
            $file = substr($path, strlen(base_path()) + 1);

            foreach ($constants as $constant) {
                $found[] = "{$file}:{$constant['line']} {$constant['name']}";
            }
        }

        sort($found);

        return $found;
    }
}
