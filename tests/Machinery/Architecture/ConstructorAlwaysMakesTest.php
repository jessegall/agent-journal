<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\ConstructorShapeScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tools\Refactoring\PHP\Tools\ConstructorsAlwaysMake;
use Tests\Architecture\TestCase;

/**
 * A model's named constructor always makes its row and gives it back: it never gives back null, an option or a yes or
 * no, never inserts only when its key is free and never reads its table first. Whether the row is there already is
 * asked by the caller, under its parent's lock.
 *
 * @phpstan-import-type ConstructorFault from ConstructorShapeScan
 */
#[TimeLimit(seconds: 20, reason: 'It parses every PHP file of the app and the domains.')]
final class ConstructorAlwaysMakesTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/ConstructorShapes';

    /**
     * The folder every model lives in.
     */
    private const string MODELS = '/Models/';

    private const string FIX = 'Make the row and give it back; the caller asks has... under its parent lock first. '
        .'php tools/refactor constructors-always-make --apply rewrites the constructors and lists the callers:';

    public function test_each_constructor_that_does_not_always_make_its_record_is_found(): void
    {
        $file = self::FIXTURES.'/Models/Booking.php';
        $expected = [
            "{$file}:26 Booking::reserve ".ConstructorShapeScan::GIVES_BACK_NOTHING,
            "{$file}:31 Booking::reserve ".ConstructorShapeScan::INSERTS_IF_ABSENT,
            "{$file}:41 Booking::claim ".ConstructorShapeScan::GIVES_BACK_NOTHING,
            "{$file}:46 Booking::claim ".ConstructorShapeScan::INSERTS_IF_ABSENT,
            "{$file}:57 Booking::stamp ".ConstructorShapeScan::INSERTS_IF_ABSENT,
            "{$file}:62 Booking::copy ".ConstructorShapeScan::READS_FIRST,
        ];

        $this->assertSame($expected, self::findingsIn([base_path(self::FIXTURES)]));
    }

    public function test_the_tool_leaves_only_the_read_for_a_person(): void
    {
        $found = self::findingsAfterTool(new ConstructorsAlwaysMake(), ConstructorShapeScan::class, [self::FIXTURES]);
        $left = array_map(self::nameOf(...), $found);

        $this->assertSame(['Booking::copy '.ConstructorShapeScan::READS_FIRST], $left);
    }

    public function test_every_model_constructor_makes_its_record(): void
    {
        $findings = self::findingsIn([app_path(), ...DomainFileReader::domainCode()]);

        $this->assertNoResults($findings, self::FIX."\n".implode("\n", $findings));
    }

    /**
     * @param  ConstructorFault  $fault
     */
    private static function nameOf(array $fault): string
    {
        $method = class_basename($fault['class']).'::'.$fault['method'];

        return "{$method} {$fault['fault']}";
    }

    /**
     * Every fault of every constructor in the folders, as "path:line Class::method fault".
     *
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function findingsIn(array $folders): array
    {
        $findings = [];

        foreach (ArchitectureTester::findingsInFolders(ConstructorShapeScan::class, $folders) as $path => $faults) {
            if (! str_contains($path, self::MODELS)) {
                continue;
            }

            foreach ($faults as $fault) {
                $findings[] = self::findingOf($path, $fault);
            }
        }

        sort($findings);

        return $findings;
    }

    /**
     * @param  ConstructorFault  $fault
     */
    private static function findingOf(string $path, array $fault): string
    {
        $relative = substr($path, strlen(base_path()) + 1);
        $method = class_basename($fault['class'])."::{$fault['method']}";

        return "{$relative}:{$fault['line']} {$method} {$fault['fault']}";
    }
}
