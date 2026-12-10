<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use App\Models\Support\Contracts\RootModel;
use App\Support\Reflection\Reflector;
use Illuminate\Support\Str;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\CommandIdScan;
use Tests\Architecture\Support\ModelIndex;
use Tests\Architecture\TestCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * No scope reads the id of a model that is no root: a child is read through its root, so a scope class
 * never takes a child's id from what the method is handed, and a root model's scope, which its resolver reads through,
 * never takes one as its value.
 */
#[TimeLimit(seconds: 30, reason: 'It parses every PHP file of app and the domains.')]
final class ScopeRootIdsTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/ScopeRootIds';

    private const string ADVICE = 'Read the child through its root: bind the root by its id and reach the child through its relation.';

    public function test_a_scope_reading_the_id_of_a_child_is_found(): void
    {
        $found = self::faultsIn([base_path(self::FIXTURES)], [app_path(), ...DomainFileReader::domainCode()]);

        $expected = ['MessageHoldingScope: messageId'];

        $this->assertSame($expected, array_map(self::shortOf(...), $found));
    }

    public function test_no_scope_reads_the_id_of_a_child(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];

        $this->assertNoResults(self::faultsIn($folders, $folders), self::ADVICE);
    }

    /**
     * @param  list<string>  $scopeFolders
     * @param  list<string>  $modelFolders
     * @return list<string>
     */
    private static function faultsIn(array $scopeFolders, array $modelFolders): array
    {
        $models = ModelIndex::in($modelFolders);
        $faults = [];

        foreach (ArchitectureTester::findingsInFolders(CommandIdScan::class, $scopeFolders) as $facts) {
            foreach ($facts as $fact) {
                if ($fact['fact'] !== 'scope' || ! self::isResolverScope($fact['class'])) {
                    continue;
                }

                foreach (array_filter($fact['ids'], $models->namesChild(...)) as $id) {
                    $faults[] = "{$fact['class']}: {$id}";
                }
            }
        }

        return $faults;
    }

    /**
     * Whether a resolver reads through the scope: a scope class, or a scope method of a root model.
     */
    private static function isResolverScope(string $scope): bool
    {
        $class = Str::before($scope, '::');

        return ! str_contains($scope, '::') || Reflector::matchesType($class, RootModel::class);
    }

    private static function shortOf(string $fault): string
    {
        return class_basename(Str::before($fault, ':')).':'.Str::after($fault, ':');
    }
}
