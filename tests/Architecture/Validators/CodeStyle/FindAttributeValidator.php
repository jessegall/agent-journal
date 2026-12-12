<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\FindAttribute;

/**
 * The one attribute of a class read as attributes(X)->first(), where findAttribute(X) gives the same Option in one call.
 * Each fault is "line<TAB>attributes(...)->first()".
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class FindAttributeValidator extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'find-attribute:1';
    }

    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::find($file->statements, self::isFirstAttribute(...)) as $call) {
            $faults[] = "{$call->getStartLine()}\tattributes(...)->first()";
        }

        return $faults;
    }

    public function message(): string
    {
        return 'Read one attribute with findAttribute(X::class). Fix them all with php tools/refactor find-attribute '
            .'--apply';
    }

    public function fixingTool(): RefactorTool
    {
        return new FindAttribute();
    }

    /**
     * Whether the node is first() with no arguments, called on another object's attributes() with one argument; the class
     * that defines findAttribute() reads its own attributes that way.
     *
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
                        'attributes(X)->first() is found; attributes(X) alone and findAttribute(X) are not',
                        ['tests/Fixtures/FindAttribute'],
                        ["11\tattributes(...)->first()"],
                        leftAfterTool: [],
                    ),
                ];
            }
        };
    }
}
