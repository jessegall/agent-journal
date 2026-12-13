<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Texts;

/**
 * One text written in the code: its words with an argument for each value in them, where it stands, the key it gets, and
 * why it stays where it is, when it does.
 */
final readonly class ProjectText
{
    private function __construct(
        public string $text,
        public string $path,
        public int $line,
        public string $key,
        public string $reason,
    ) {}

    /**
     * A text that moves to the key.
     */
    public static function moved(string $text, string $path, int $line, string $key): self
    {
        return new self($text, $path, $line, $key, '');
    }

    /**
     * A text nobody reads, which stays in the code for the reason.
     */
    public static function left(string $text, string $path, int $line, string $reason): self
    {
        return new self($text, $path, $line, '', $reason);
    }

    /**
     * Whether the text gets a key.
     */
    public function isMoved(): bool
    {
        return $this->key !== '';
    }

    /**
     * The same text under another key.
     */
    public function withKey(string $key): self
    {
        return new self($this->text, $this->path, $this->line, $key, $this->reason);
    }

    /**
     * The owner whose file holds the key: core, or the domain.
     */
    public function owner(): string
    {
        return explode('.', $this->key, 2)[0];
    }

    /**
     * The first words of the text in one key segment, which keeps two texts of one place apart.
     */
    public function slug(int $wordCount): string
    {
        $withoutArguments = (string) preg_replace('/:[a-z_]+/', ' ', strtolower($this->text));

        preg_match_all('/[a-z0-9]+/', str_replace("'", '', $withoutArguments), $words);

        $first = array_slice($words[0], 0, $wordCount);

        if ($first === []) {
            return 'text';
        }

        return implode('_', $first);
    }
}
