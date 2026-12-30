<?php

declare(strict_types=1);

namespace Domain\Artifacts\Release;

use Domain\Artifacts\Still\StillElement;

/**
 * Lists every word a public copy sends out: its text, its attributes and the strings of its styles, each once.
 */
final readonly class ReleaseWords
{
    public function __construct(private ReleaseCss $css) {}

    /**
     * @param  StillElement  $body
     * @param  string  $sheet  the stylesheet of the copy
     * @return list<array{where: string, words: string}>
     */
    public function of(StillElement $body, string $sheet): array
    {
        $found = [];

        $this->gather($body, $found);

        $this->add($found, 'style', ...$this->css->strings($sheet));

        return array_values($found);
    }

    /**
     * @param  StillElement  $element
     * @param  array<string, array{where: string, words: string}>  $found
     * @return void
     */
    private function gather(StillElement $element, array &$found): void
    {
        foreach ($element->attributes as $name => $value) {
            if ($name === 'style') {
                $this->add($found, 'style', ...$this->css->strings($value));
            } else {
                $this->add($found, $name, $value);
            }
        }

        foreach ($element->children as $child) {
            if (is_string($child)) {
                $this->add($found, 'text', $child);
            } else {
                $this->gather($child, $found);
            }
        }
    }

    /**
     * @param  array<string, array{where: string, words: string}>  $found
     * @param  string  $where
     * @param  string  ...$words
     * @return void
     */
    private function add(array &$found, string $where, string ...$words): void
    {
        foreach ($words as $text) {
            $plain = trim((string) preg_replace('/\s+/', ' ', $text));

            if (strlen($plain) > 0) {
                $found[$where."\n".$plain] ??= [
                    'where' => $where,
                    'words' => $plain,
                ];
            }
        }
    }
}
