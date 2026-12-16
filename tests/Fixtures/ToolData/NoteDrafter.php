<?php

declare(strict_types=1);

namespace Tests\Fixtures\ToolData;

/**
 * A helper that makes the Data of a note from loose values.
 */
final readonly class NoteDrafter
{
    /**
     * The note's Data.
     */
    public function draft(string $text, int $version): NoteDraftData
    {
        return new NoteDraftData($text, $version);
    }

    /**
     * The key of the text.
     */
    public function keyOf(string $text): string
    {
        return $text;
    }
}
