<?php

declare(strict_types=1);

namespace Tests\Support\ExtensionGuide;

/**
 * One code block of a page: the line it opens at, its language and its code.
 */
final readonly class GuideBlock
{
    public function __construct(public int $line, public string $language, public string $code) {}
}
