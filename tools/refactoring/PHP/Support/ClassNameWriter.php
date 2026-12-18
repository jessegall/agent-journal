<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;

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
        $namespace = $file->namespaceNode()?->name?->toString() ?? '';
        $imported = $file->imports()[strtolower($short)] ?? null;
        $name = new Name($short);

        if ($namespace !== ClassNameText::namespaceOf($class) && $imported === null) {
            $file->import($class);
        }

        if ($imported !== null && $imported !== $class) {
            $name = new FullyQualified($class);
        }

        $name->setAttribute('resolvedName', new FullyQualified($class));

        return $name;
    }
}
