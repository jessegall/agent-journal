<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use Closure;
use Override;
use PHPStan\PhpDocParser\Ast\AbstractNodeVisitor;
use PHPStan\PhpDocParser\Ast\Node;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;

/**
 * Gives each class name in a doc comment's types the name the map returns for it; a name in small letters, such as
 * int or list, stays.
 */
final class DocumentTypeNameVisitor extends AbstractNodeVisitor
{
    /**
     * @param  Closure(string): string  $map
     */
    public function __construct(private readonly Closure $map) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function enterNode(Node $node): Node|null
    {
        if ($node instanceof IdentifierTypeNode && ! ctype_lower($node->name[0])) {
            $node->name = ($this->map)($node->name);
        }

        return null;
    }
}
