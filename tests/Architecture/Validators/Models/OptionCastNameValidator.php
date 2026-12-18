<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use App\Casts\OptionCast;
use App\Engine\Options\Option;
use Override;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Models\OptionCastNameWriter;

/**
 * A model's casts() that names Option or OptionCast, where it names ClearableOption, the Option a model's column gives.
 * Each fault is "line".
 *
 * @extends CodeValidator<string>
 */
final readonly class OptionCastNameValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'option-cast-names:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassMethod::class) as $method) {
            if ($method->name->toString() !== 'casts') {
                continue;
            }

            foreach (self::castClassesIn($method) as $fetch) {
                $isOptionCast = $fetch->class instanceof Name && in_array($fetch->class->toString(), [
                    OptionCast::class,
                    Option::class,
                ], true);

                if ($isOptionCast) {
                    $faults[] = (string) $fetch->getStartLine();
                }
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
        return 'A model column that holds an Option casts to ClearableOption::class or ClearableOption::asCast(...), '
            .'never Option or OptionCast: php tools/refactor option-cast-names --apply';
    }

    /**
     * The class names of the method's casts: X::class and the class of X::asCast(...).
     *
     * @param  ClassMethod  $method
     * @return list<ClassConstFetch|StaticCall>
     */
    private static function castClassesIn(ClassMethod $method): array
    {
        return [
            ...NodeIndex::findInstanceOf($method->stmts ?? [], ClassConstFetch::class),
            ...NodeIndex::findInstanceOf($method->stmts ?? [], StaticCall::class),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new OptionCastNameWriter();
    }

    // ----------[ Tests ]----------

    /**
     * Its fixtures.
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
                        'Option and OptionCast in casts() are found; ClearableOption and a Data attribute are not',
                        [
                            'tests/Fixtures/OptionCastNames',
                        ],
                        [
                            '21',
                            '22',
                        ],
                        [],
                    ),
                ];
            }
        };
    }
}
