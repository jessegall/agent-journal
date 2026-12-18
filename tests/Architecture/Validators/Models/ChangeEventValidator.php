<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ModelClassReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A change of a model, other than its updateWith, that raises the model's general <Model>Updated event: each change
 * raises an event of its own named for what happened, which extends <Model>Updated. Each fault is "line  <Model>::
 * <method> raises <Model>Updated".
 *
 * @extends CodeValidator<string>
 */
final readonly class ChangeEventValidator extends CodeValidator
{
    /**
     * The methods that change the record as a whole, whose event is the general one.
     */
    private const array GENERAL_CHANGES = [
        'updateWith',
        'create',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'change-events:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (ModelClassReader::in($file) as $model) {
            $name = $model->name?->toString();
            $general = "{$name}Updated";

            foreach ($model->getMethods() as $method) {
                if (in_array($method->name->toString(), self::GENERAL_CHANGES, true)) {
                    continue;
                }

                foreach (self::raisesOf($method, $general) as $line) {
                    $faults[] = "{$line}\t{$name}::{$method->name} raises {$general}";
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
        return 'A change raises an event named for what happened, which extends the model\'s Updated event; only '
            .'updateWith raises the general one: php tools/refactor change-events --list=<file> --apply, each line '
            .'"<Model>::<method> <Event>"';
    }

    /**
     * The lines where the method raises the general event.
     *
     * @param  ClassMethod  $method
     * @param  string  $general
     * @return list<int>
     */
    private static function raisesOf(ClassMethod $method, string $general): array
    {
        $lines = [];

        foreach (NodeIndex::findInstanceOf($method->stmts ?? [], MethodCall::class) as $call) {
            $isRaise = $call->name instanceof Identifier && $call->name->toString() === 'raise';
            $first = $isRaise && ! $call->isPartialFunctionApplication() ? ($call->getArgs()[0]->value ?? null) : null;
            $isGeneral = $first instanceof New_ && $first->class instanceof Name && $first->class->getLast() === $general;

            if ($isGeneral) {
                $lines[] = $call->getStartLine();
            }
        }

        return $lines;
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
                        'a change raising the general Updated event is found; updateWith and a specific event are not',
                        [
                            'tests/Fixtures/ChangeEvents',
                        ],
                        [
                            "28\tLamp::dim raises LampUpdated",
                        ],
                        [],
                    ),
                ];
            }
        };
    }
}
