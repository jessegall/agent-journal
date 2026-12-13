<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use PhpParser\Node;

/**
 * A declared type as a doc comment writes it.
 */
final class DocumentedType
{
    /**
     * The type's own text, with a leading ? written as |null.
     */
    public static function of(TreeFile $file, Node $type): string
    {
        $start = $type->getStartFilePos();
        $length = $type->getEndFilePos() - $start + 1;
        $text = substr($file->code, $start, $length);

        if (str_starts_with($text, '?')) {
            return substr($text, 1).'|null';
        }

        return $text;
    }
}
