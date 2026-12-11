<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Rebuild;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt\Foreach_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A loop over a property's attributes that reads the property itself, where the attribute is handed its property and
 * answers for it. Each fault is "line<TAB>$variable".
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class PropertyAttributeValidator extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    private const array ATTRIBUTE_READS = [
        'attributes',
        'findAttribute',
    ];

    public function key(): string
    {
        return 'property-attribute:1';
    }

    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Foreach_::class) as $loop) {
            $owner = self::attributeOwnerOf($loop);

            if ($owner === null) {
                continue;
            }

            foreach (NodeIndex::find($loop->stmts, static fn (Node $node): bool => self::isVariable($node, $owner)) as $use) {
                $faults[] = "{$use->getStartLine()}\t\${$owner}";
            }
        }

        return $faults;
    }

    public function message(): string
    {
        return 'Ask the attribute, not the property it is written on: implement PropertyAttribute, and let the '
            .'attribute read its property and name what it fills.';
    }

    /**
     * The variable whose attributes the loop walks, such as $property in foreach ($property->findAttribute(...)); none
     * for any other loop.
     */
    private static function attributeOwnerOf(Foreach_ $loop): string|null
    {
        $call = NodeIndex::findFirst($loop->expr, self::isAttributesCall(...));
        $owner = $call instanceof MethodCall ? $call->var : null;

        return $owner instanceof Variable && is_string($owner->name) ? $owner->name : null;
    }

    /**
     * Whether the node reads attributes on a variable: attributes() or findAttribute().
     */
    private static function isAttributesCall(Node $node): bool
    {
        return $node instanceof MethodCall
            && $node->name instanceof Identifier
            && in_array($node->name->name, self::ATTRIBUTE_READS, true)
            && $node->var instanceof Variable;
    }

    /**
     * Whether the node is the named variable.
     */
    private static function isVariable(Node $node, string $name): bool
    {
        return $node instanceof Variable && $node->name === $name;
    }

    // ----------[ Tests ]----------

    /**
     * A loop over attributes that reads their property is found.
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
                        'a loop over attributes that reads the property is found; one that asks the attribute is not',
                        ['tests/Fixtures/PropertyAttributes'],
                        ["15\t\$property"],
                    ),
                ];
            }
        };
    }
}
