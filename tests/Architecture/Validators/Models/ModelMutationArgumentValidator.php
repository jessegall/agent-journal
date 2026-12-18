<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\IdParameterReader;
use Tests\Architecture\Support\ModelClassReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A model's method that changes it takes the records it works on and the change's Data, never an id of a record, by name
 * or by what it does with it. Each fault is "line<TAB>Class::method takes what".
 *
 * @extends CodeValidator<string>
 */
final readonly class ModelMutationArgumentValidator extends CodeValidator
{
    /**
     * The calls that change the record they are made on.
     */
    private const array CHANGE_CALLS = [
        'save',
        'delete',
        'raise',
        'fillFromData',
        'changeState',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'model-mutation-arguments:4';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (ModelClassReader::in($file) as $model) {
            foreach (array_filter($model->getMethods(), self::isMutation(...)) as $method) {
                array_push($faults, ...self::idsTakenBy($model, $method));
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
        return 'A method that changes a model takes the model it works on, an Option of it when it may be missing, and the change\'s Data, never an id.';
    }

    /**
     * Whether the method changes the model: public, not static, and saving, deleting or raising an event.
     */
    private static function isMutation(ClassMethod $method): bool
    {
        if ($method->isStatic() || ! $method->isPublic() || $method->name->toString() === '__construct') {
            return false;
        }

        return NodeIndex::findFirst($method->stmts ?? [], self::changesRecord(...)) !== null;
    }

    /**
     * Whether the node changes the record: it saves, deletes, raises an event, fills it from a Data or changes its state,
     * or sets one of its columns.
     */
    private static function changesRecord(Node $node): bool
    {
        $isChangeCall = $node instanceof MethodCall
            && $node->name instanceof Identifier
            && in_array($node->name->toString(), self::CHANGE_CALLS, true);

        return $isChangeCall || self::setsModelColumn($node);
    }

    /**
     * Whether the node assigns a value to a column of the model itself.
     */
    private static function setsModelColumn(Node $node): bool
    {
        return $node instanceof Node\Expr\Assign
            && $node->var instanceof Node\Expr\PropertyFetch
            && $node->var->var instanceof Variable
            && $node->var->var->name === 'this';
    }

    /**
     * Each parameter of the method that takes an id, with what it names.
     *
     * @param  Class_  $model
     * @param  ClassMethod  $method
     * @return list<string>
     */
    private static function idsTakenBy(Class_ $model, ClassMethod $method): array
    {
        $ids = IdParameterReader::idsOf($method);
        $faults = [];

        foreach ($method->params as $parameter) {
            $name = $parameter->var instanceof Variable && is_string($parameter->var->name) ? $parameter->var->name : '';

            if (isset($ids[$name])) {
                $faults[] = "{$parameter->getStartLine()}\t{$model->name}::{$method->name} takes {$ids[$name]}";
            }
        }

        return $faults;
    }

    // ----------[ Tests ]----------

    /**
     * A change taking an id is found.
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
                        'a change taking an id, by name or as an Option it writes into an id column, is found; a model, a '
                            .'loose value and a read are kept',
                        [
                            'tests/Fixtures/ModelMutationArgumentValidator',
                        ],
                        [
                            "12\tLamp::moveTo takes the id roomId",
                            "40\tLamp::hang takes hook as hook_id",
                        ],
                    ),
                ];
            }
        };
    }
}
