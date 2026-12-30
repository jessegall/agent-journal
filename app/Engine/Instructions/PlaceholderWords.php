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
        return strtr($text, $this->marks());
    }

    /**
     * The text with each of those words as its placeholder again.
     */
    public function stored(string $text): string
    {
        return strtr($text, array_flip($this->marks()));
    }

    /**
     * The words between angle marks each placeholder stands for.
     *
     * @return array<string, string>
     */
    private function marks(): array
    {
        $marks = [];

        foreach ($this->composer->placeholderDescriptions() as $key => $words) {
            $marks["{{ {$key} }}"] = "‹{$words}›";
        }

        return $marks;
    }
}
