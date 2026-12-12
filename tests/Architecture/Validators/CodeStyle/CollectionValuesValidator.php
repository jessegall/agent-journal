<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\CollectionValueRewriter;

/**
 * A collection turned into a list with array_values() around its all(), where ->values()->all() says the same in one
 * chain. Each fault is "line<TAB>array_values(...->all())".
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class CollectionValuesValidator extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'collection-values:1';
    }

    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::find($file->statements, self::isValuesOfAll(...)) as $call) {
            $faults[] = "{$call->getStartLine()}\tarray_values(...->all())";
        }

        return $faults;
    }

    public function message(): string
    {
        return 'Chain the list: ->values()->all() in place of array_values(...->all()). Fix them all with '
            .'php tools/refactor collection-values --apply';
    }

    public function fixingTool(): RefactorTool
    {
        return new CollectionValueRewriter();
    }

    /**
     * Whether the node is array_values() around a call of all() with no arguments.
     *
     * @return bool
     */
    public static function isValuesOfAll(Node $node): bool
    {
        $isArrayValues = $node instanceof FuncCall
            && $node->name instanceof Name
            && $node->name->toLowerString() === 'array_values'
            && ! $node->isFirstClassCallable()
            && count($node->getArgs()) === 1;
        $inner = $isArrayValues ? $node->getArgs()[0]->value : null;

        return $inner instanceof MethodCall
            && $inner->name instanceof Identifier
            && $inner->name->name === 'all'
            && $inner->getRawArgs() === [];
    }

    // ----------[ Tests ]----------

    /**
     * No collection is listed with array_values() around its all().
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
                return [
                    new FixtureCase(
                        'array_values around all() is found; values()->all() and array_values of anything else are not',
                        ['tests/Fixtures/CollectionValues'],
                        ["13\tarray_values(...->all())"],
                        leftAfterTool: [],
                    ),
                ];
            }
        };
    }
}
