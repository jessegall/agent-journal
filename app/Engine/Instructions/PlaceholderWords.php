<?php

declare(strict_types=1);

namespace App\Engine\Instructions;

use App\Engine\Instructions\Contracts\InstructionComposer;

/**
 * Writes the placeholders of a text as what they stand for, for a user who reads it, and back again.
 */
final readonly class PlaceholderWords
{
    public function __construct(private InstructionComposer $composer) {}

    /**
     * The text with each placeholder as its words between angle marks.
     */
    public function shown(string $text): string
    {
        foreach ($this->composer->placeholderDescriptions() as $key => $words) {
            $text = str_replace("{{ {$key} }}", "‹{$words}›", $text);
        }

        return $text;
    }

    /**
     * The text with each of those words as its placeholder again.
     */
    public function stored(string $text): string
    {
        foreach ($this->composer->placeholderDescriptions() as $key => $words) {
            $text = str_replace("‹{$words}›", "{{ {$key} }}", $text);
        }

        return $text;
    }
}
