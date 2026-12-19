<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use PhpParser\Node;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\NodeFinder;

/**
 * Writes the name a file uses for a class, importing the class where the file can.
 */
final readonly class ClassNameWriter
{
    /**
     * The name the file writes for the class: short when the file imports it, is in its namespace, or can import it.
     */
    public static function nameFor(TreeFile $file, string $class): Name
    {
        $short = ClassNameText::shortName($class);
        $imported = $file->imports()[strtolower($short)] ?? null;
        $name = new Name($short);

        if (! $file->sharesNamespaceWith($class) && $imported === null) {
            $file->import($class);
        }

        if ($imported !== null && $imported !== $class) {
            $name = new FullyQualified($class);
        }

        $name->setAttribute('resolvedName', new FullyQualified($class));

        return $name;
    }

    /**
     * Writes each whole class name in the node the way the file names the class, importing it where the file can.
     */
    public static function shortenNamesIn(TreeFile $file, Node $holder): void
    {
        NodeReplacer::linkChildren($holder);

        foreach (new NodeFinder()->findInstanceOf([$holder], FullyQualified::class) as $name) {
            NodeReplacer::replace($name, self::nameFor($file, $name->toString()));
        }
    }
}
