<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\FindAttribute;

/**
 * The one attribute of a class read as attributes(X)->first(), where findAttribute(X) gives the same Option in one call.
 * Each fault is "line<TAB>attributes(...)->first()".
 *
 * @extends CodeValidator<string>
 */
final readonly class FindAttributeValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'find-attribute:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::find($file->statements, self::isFirstAttribute(...)) as $call) {
            $faults[] = "{$call->getStartLine()}\tattributes(...)->first()";
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Read one attribute with findAttribute(X::class). Fix them all with php tools/refactor find-attribute '
            .'--apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new FindAttribute();
    }

    /**
     * Whether the node is first() with no arguments, called on another object's attributes() with one argument; the class
     * that defines findAttribute() reads its own attributes that way.
     *
     * @param  Node  $node
     * @return bool
     */
    public static function isFirstAttribute(Node $node): bool
    {
        $isFirst = $node instanceof MethodCall
            && $node->name instanceof Identifier
            && $node->name->name === 'first'
            && $node->getRawArgs() === [];

        $inner = $isFirst ? $node->var : null;

        $isSelfRead = $inner instanceof MethodCall && $inner->var instanceof Variable && $inner->var->name === 'this';

        return $inner instanceof MethodCall
            && $inner->name instanceof Identifier
            && $inner->name->name === 'attributes'
            && count($inner->getRawArgs()) === 1
            && ! $isSelfRead;
    }

    // ----------[ Tests ]----------

    /**
     * attributes(X)->first() is found.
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
                        'attributes(X)->first() is found; attributes(X) alone and findAttribute(X) are not',
                        [
                            'tests/Fixtures/FindAttribute',
                        ],
                        [
                            "11\tattributes(...)->first()",
                        ],
                        leftAfterTool: [],
                    ),
                ];
            }
        };
    }
}
