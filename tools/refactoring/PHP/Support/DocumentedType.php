<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use PhpParser\Node;
use PhpParser\PrettyPrinter\Standard;

/**
 * A declared type as a doc comment writes it.
 */
final class DocumentedType
{
    /**
     * The type's own text, with a leading ? written as |null.
     */
    public static function of(Node $type): string
    {
        $text = new Standard()->prettyPrint([$type]);

        if (str_starts_with($text, '?')) {
            return substr($text, 1).'|null';
        }

        return $text;
    }
}
