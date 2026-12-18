<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ConstructorOrderReader;
use Tests\Architecture\Support\ModelClassReader;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Models\ConstructorOrderWriter;

/**
 * A model's static constructor that sets up its record out of order: after new self() come its links, the fill from
 * its Data, its id, the values it copies and the values it works out, then the save. Each fault is "line<TAB>Model::method".
 *
 * @extends CodeValidator<string>
 */
final readonly class ConstructorOrderValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'constructor-orders:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (ModelClassReader::in($file) as $model) {
            foreach (ConstructorOrderReader::unorderedIn($model) as [$method]) {
                $faults[] = "{$method->getStartLine()}\t{$model->name}::{$method->name}";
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
        return 'A constructor sets up its record in order: links, fillFromData, the id, copied values, worked-out values, '
            .'then the save: php tools/refactor constructor-orders statement-spacing --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new ConstructorOrderWriter();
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
                        'a set-up out of order is found; one in order, and one that reads what it set, are not',
                        [
                            'tests/Fixtures/ConstructorOrders',
                        ],
                        [
                            "15\tLamp::create",
                        ],
                        [],
                    ),
                ];
            }
        };
    }
}
