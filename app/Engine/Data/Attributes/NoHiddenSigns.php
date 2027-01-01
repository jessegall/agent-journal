<?php

declare(strict_types=1);

namespace App\Engine\Data\Attributes;

use Attribute;
use Spatie\LaravelData\Attributes\Validation\NotRegex;

/**
 * Refuses a text with a sign a reader can't see, or one that changes how the rest reads: control signs, signs without
 * width and signs that turn the reading direction. A text of several lines may hold line ends and tabs.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final class NoHiddenSigns extends NotRegex
{
    private const string UNSEEN = '[\p{C}\p{Zl}\p{Zp}\x{034F}\x{115F}\x{1160}\x{3164}\x{FFA0}]';

    /**
     * The same, but for line ends and tabs.
     */
    private const string UNSEEN_IN_LINES = '(?![\n\r\t])[\p{C}\p{Zl}\p{Zp}\x{034F}\x{115F}\x{1160}\x{3164}\x{FFA0}]';

    public function __construct(bool $isOfLines = false)
    {
        $unseen = $isOfLines ? self::UNSEEN_IN_LINES : self::UNSEEN;

        parent::__construct("/{$unseen}/u");
    }
}
