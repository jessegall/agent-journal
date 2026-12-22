<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name;

/**
 * The call that gives a text by its key, which stands in the code for that text.
 */
final class TranslationCall
{
    /**
     * The function name.
     */
    public const string FUNCTION_NAME = '__';

    /**
     * Whether the node is such a call.
     */
    public static function is(Node $node): bool
    {
        return $node instanceof FuncCall
            && $node->name instanceof Name
            && $node->name->toString() === self::FUNCTION_NAME;
    }
}
