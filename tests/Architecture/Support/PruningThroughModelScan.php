<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * The classes that prune records beside PruneModels: a retention or expiry class that deletes records, and a console
 * command named for pruning. PruningThroughModelsTest reads it.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class PruningThroughModelScan extends ArchitectureValidator
{
    private const string KEEPING_NAME = '/(Retention|Expiry)$/';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'pruning-through-models-1';
    }

    /**
     * @return list<string>
     */
    public function collect(ParsedFile $file): array
    {
        $classes = NodeIndex::findInstanceOf($file->statements, Class_::class);
        $pruners = array_filter($classes, self::isPruner(...));

        return array_values(array_map(static fn (Class_ $class) => (string) $class->name, $pruners));
    }

    private static function isPruner(Class_ $class): bool
    {
        $name = (string) $class->name;
        $isKeepingClass = self::regexMatch(self::KEEPING_NAME, $name) === 1 && self::deletes($class);
        $isPruneCommand = str_starts_with($name, 'Prune') && $class->extends?->getLast() === 'Command';

        return $isKeepingClass || $isPruneCommand;
    }

    private static function deletes(Class_ $class): bool
    {
        $calls = NodeIndex::findInstanceOf($class->stmts, Expr\MethodCall::class);

        return array_any($calls, self::isDelete(...));
    }

    private static function isDelete(Expr\MethodCall $call): bool
    {
        return $call->name instanceof Node\Identifier && $call->name->toString() === 'delete';
    }

    // ----------[ Tests ]----------

    /**
     * Records are pruned only through their model: a model uses Laravel's Prunable or MassPrunable with its prunable()
     * query, and PruneModels prunes every one. No retention or expiry class deletes records, and no console command prunes
     * one model on its own.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('a retention class that deletes is found and a prunable model is not', ['tests/Deprecated/Fixtures/PruningThroughModels'], ['NoteRetention']), new FixtureCase('records are pruned only through their model', ['tests/Deprecated/Fixtures/PruningThroughModels'], ['NoteRetention'])];
            }

            private const string FIXTURES = 'tests/Deprecated/Fixtures/PruningThroughModels';

            private const string FIX = 'Give the model Prunable or MassPrunable with its prunable() query, so PruneModels prunes it:';

            public function test_a_retention_class_that_deletes_is_found_and_a_prunable_model_is_not(): void
            {
                $this->assertSame(['NoteRetention'], self::findingsIn([base_path(self::FIXTURES)]));
            }

            public function test_records_are_pruned_only_through_their_model(): void
            {
                $found = self::findingsIn([app_path(), ...DomainFileReader::domainCode()]);

                $this->assertNoResults($found, self::FIX);
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private static function findingsIn(array $folders): array
            {
                $found = [];

                foreach (ArchitectureTester::findingsInFolders(PruningThroughModelScan::class, $folders) as $findings) {
                    array_push($found, ...$findings);
                }

                sort($found);

                return $found;
            }
        };
    }
}
