<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Utils\ServiceKeyShape;
use SensitiveParameter;

/**
 * Finds the access keys of well-known services in a text, so none is passed on by mistake.
 */
final readonly class MessageKeyFilter
{
    /**
     * What such a key looks like: the first letters of its service and at least twenty more.
     */
    private const string PATTERN = ServiceKeyShape::START.'[A-Za-z0-9_-]{20,}';

    /**
     * What such a key looks like, as an expression the browser reads too.
     */
    public static function pattern(): string
    {
        return self::PATTERN;
    }

    /**
     * Whether the text holds no such key.
     */
    public static function allows(#[SensitiveParameter] string $text): bool
    {
        return preg_match('~'.self::PATTERN.'~', $text) === 0;
    }
}
