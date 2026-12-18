<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ModelClassReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Models\ModelSetCallWriter;

/**
 * A model that calls a saving setter, assign<Link>(...), in one of its own methods: inside a model a link is set with
 * set<Link>(...) and the model saves once itself, so nothing saves twice. Each fault is "line<TAB>Class calls method".
 *
 * @extends CodeValidator<string>
 */
final readonly class ModelAssignCallValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'model-assign-calls:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if (! ModelClassReader::isModel($class)) {
                continue;
            }

            foreach (ModelSetCallWriter::assignCallsIn($class) as $call) {
                $method = $call->name instanceof Identifier ? $call->name->toString() : '';

                $faults[] = "{$call->getStartLine()}\t{$class->name} calls {$method}";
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
        return 'A model sets its links with set<Link>(...) and saves once itself, never through assign<Link>(...): '
            .'php tools/refactor model-set-calls --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new ModelSetCallWriter();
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
                        'a saving setter called inside the model is found; the plain setter is not',
                        [
                            'tests/Fixtures/ModelAssignCalls',
                        ],
                        [
                            "17\tLamp calls assignRoom",
                            "22\tLamp calls assignRoom",
                        ],
                        [],
                    ),
                ];
            }
        };
    }
}
