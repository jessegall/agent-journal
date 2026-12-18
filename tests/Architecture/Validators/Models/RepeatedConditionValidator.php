<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ScopeConditionReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Models\RepeatedConditionWriter;

/**
 * A scope that writes out the condition of another scope of its model instead of calling it, so one check stands in
 * two places. Each fault is "line<TAB>Model::scope<TAB>the scope whose condition it repeats".
 *
 * @extends CodeValidator<string>
 */
final readonly class RepeatedConditionValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'repeated-check:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $type) {
            foreach (self::faultsOf($type) as $fault) {
                $faults[] = $fault;
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Call the scope whose condition this scope writes out again, so the check stands once: php tools/refactor '
            .'repeated-conditions --apply. Where two scopes are the same check, keep one and call it in place of the other.';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new RepeatedConditionWriter();
    }

    /**
     * The faults of one class: each scope against every scope whose whole condition it writes out again.
     *
     * @param  ClassLike  $type
     * @return list<string>
     */
    private static function faultsOf(ClassLike $type): array
    {
        $typeName = $type->name?->toString() ?? 'class@anonymous';
        $faults = [];

        foreach (ScopeConditionReader::repeatsOf($type) as $repeat) {
            $scope = $repeat->scope->scope;

            $faults[] = "{$scope->getStartLine()}\t{$typeName}::{$scope->name->toString()}\t{$repeat->repeated->scope->name->toString()}";
        }

        return $faults;
    }

    // ----------[ Tests ]----------

    /**
     * No scope writes out the condition of another scope of its model.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a scope that writes out another scope\'s condition, or tests exactly what an earlier scope tests, is found; one that tests another value or calls the scope is not',
                        [
                            'tests/Fixtures/RepeatedChecks',
                        ],
                        [
                            "19\tRun::working\tnotEnded",
                            "25\tRun::open\tnotEnded",
                            "43\tRun::endedForOwner\tended",
                            "49\tRun::openOfOwner\tnotEnded",
                            "49\tRun::openOfOwner\tforOwner",
                        ],
                    ),
                ];
            }
        };
    }
}
