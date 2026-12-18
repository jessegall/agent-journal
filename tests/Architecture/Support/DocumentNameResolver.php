<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\UseItem;
use Tests\Support\ScanCache\NodeIndex;

/**
 * Resolves the class names a doc comment writes against the imports and the namespace of its file.
 */
final readonly class DocumentNameResolver
{
    /**
     * The key the file's namespace stands under in its imports.
     */
    private const string NAMESPACE_KEY = '@namespace';

    /**
     * @param  array<string, string>  $imports  the file's imports by the name it uses for each in small letters, and its
     *                                          namespace under @namespace
     */
    private function __construct(
        private array $imports,
    ) {}

    /**
     * The resolver of the file the statements make up.
     *
     * @param  list<Node>  $statements
     * @return self
     */
    public static function of(array $statements): self
    {
        $namespace = NodeIndex::findFirstInstanceOf($statements, Namespace_::class);
        $imports = [self::NAMESPACE_KEY => $namespace?->name?->toString() ?? 'none'];

        foreach (NodeIndex::findInstanceOf($statements, UseItem::class) as $item) {
            $imports[strtolower($item->getAlias()->toString())] = $item->name->toString();
        }

        return new self($imports);
    }

    /**
     * The resolver of the file the node stands in.
     */
    public static function at(Node $node): self
    {
        $top = $node;

        while ($top->getAttribute('parent') instanceof Node) {
            $top = $top->getAttribute('parent');
        }

        return self::of([$top]);
    }

    /**
     * The name a doc type writes, fully qualified when it starts with a backslash.
     */
    public static function nameOf(string $written): Name
    {
        $isFullyQualified = $written[0] === '\\';

        if ($isFullyQualified) {
            return new Name\FullyQualified(substr($written, 1));
        }

        return new Name($written);
    }

    /**
     * The full name a class name of the file stands for: itself when written in full, else its import, else the name
     * in the file's namespace.
     */
    public function fullNameOf(string $written): string
    {
        $name = self::nameOf($written);
        $imported = $this->imports[strtolower($name->getFirst())] ?? null;

        return match (true) {
            $name->isFullyQualified() => $name->toString(),
            $imported !== null => Name::concat(new Name($imported), $name->slice(1))->toString(),
            default => Name::concat(new Name($this->imports[self::NAMESPACE_KEY]), $name)->toString(),
        };
    }
}
