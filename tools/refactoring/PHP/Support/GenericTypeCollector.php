<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use Override;
use PHPStan\PhpDocParser\Ast\AbstractNodeVisitor;
use PHPStan\PhpDocParser\Ast\Node;
use PHPStan\PhpDocParser\Ast\Type\GenericTypeNode;

/**
 * Collects every generic type of one doc comment, such as Option<string>.
 */
final class GenericTypeCollector extends AbstractNodeVisitor
{
    /**
     * @var list<GenericTypeNode>
     */
    public array $types = [];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function enterNode(Node $node): null
    {
        if ($node instanceof GenericTypeNode) {
            $this->types[] = $node;
        }

        return null;
    }
}
