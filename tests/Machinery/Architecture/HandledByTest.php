<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use App\Bus\Command;
use App\Support\Reflection\Reflector;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\HandledByScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

#[TimeLimit(seconds: 20, reason: 'It scans PHP source in the app and its domains.')]
final class HandledByTest extends TestCase
{
    public function test_a_missing_attribute_or_class_is_found(): void
    {
        $path = base_path('tests/Fixtures/HandledBy/Commands.php.fixture');

        $this->assertSame([11, 13], self::missingHandlers(ArchitectureTester::findings(HandledByScan::class, [$path])));
    }

    public function test_every_command_names_an_existing_handler(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];

        $missing = [];

        foreach (ArchitectureTester::findingsInFolders(HandledByScan::class, $folders) as $path => $declarations) {
            foreach (self::missingHandlers($declarations) as $line) {
                $missing[] = "{$path}:{$line}";
            }
        }

        $this->assertNoResults($missing);
    }

    /**
     * @param  list<array{line: int, parent: string, handler: string|null}>  $declarations
     * @return list<int>
     */
    private static function missingHandlers(array $declarations): array
    {
        return array_column(array_filter($declarations, self::hasMissingHandler(...)), 'line');
    }

    /** @param array{line: int, parent: string, handler: string|null} $declaration */
    private static function hasMissingHandler(array $declaration): bool
    {
        $parent = $declaration['parent'];
        $handler = $declaration['handler'];

        return ($parent === Command::class || Reflector::factory()->isSubclassOf($parent, Command::class))
            && ($handler === null || ! Reflector::isExistingClass($handler));
    }
}
