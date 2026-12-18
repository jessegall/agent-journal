<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use App\Casts\OptionCast;
use Override;
use PhpParser\Node\Expr\ClassConstFetch;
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
 * A model's casts() that names OptionCast, where it names Option::class, which gives OptionCast as its cast. Each
 * fault is "line".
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

            foreach (NodeIndex::findInstanceOf($method->stmts ?? [], ClassConstFetch::class) as $fetch) {
                $isOptionCast = $fetch->class instanceof Name && $fetch->class->toString() === OptionCast::class;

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
        return 'A model column that holds an Option casts to Option::class, never OptionCast::class: '
            .'php tools/refactor option-cast-names --apply';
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
                        'OptionCast in casts() is found; Option::class and a Data attribute are not',
                        [
                            'tests/Fixtures/OptionCastNames',
                        ],
                        [
                            '22',
                        ],
                        [],
                    ),
                ];
            }
        };
    }
}
