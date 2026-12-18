<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Texts;

use App\Engine\Options\Option;
use Illuminate\Support\Str;
use PhpParser\Node;
use PhpParser\Node\Expr;

/**
 * One text written in the code: its words with an argument for each value in them, where it stands, the key it gets, and
 * why it stays where it is, when it does.
 */
final readonly class ProjectText
{
    /**
     * @param  string  $text
     * @param  string  $path
     * @param  int  $line
     * @param  string  $key
     * @param  string  $reason
     * @param  Node|FrontendTextPosition|null  $position  the text in the code, none for one that stays
     * @param  array<string, Expr>  $arguments  the values a text in PHP holds, by their names
     */
    private function __construct(
        public string $text,
        public string $path,
        public int $line,
        public string $key,
        public string $reason,
        public Node|FrontendTextPosition|null $position = null,
        public array $arguments = [],
    ) {}

    /**
     * A text that moves to the key.
     *
     * @param  string  $text
     * @param  string  $path
     * @param  int  $line
     * @param  string  $key
     * @param  Node|FrontendTextPosition|null  $position
     * @param  array<string, Expr>  $arguments
     * @return self
     */
    public static function moved(
        string $text,
        string $path,
        int $line,
        string $key,
        Node|FrontendTextPosition|null $position = null,
        array $arguments = [],
    ): self {
        return new self(
            $text,
            $path,
            $line,
            $key,
            '',
            $position,
            $arguments,
        );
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
        return Option::fromText($this->key)->isDefined();
    }

    /**
     * The same text under another key.
     */
    public function withKey(string $key): self
    {
        return new self(
            $this->text,
            $this->path,
            $this->line,
            $key,
            $this->reason,
            $this->position,
            $this->arguments,
        );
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

        preg_match_all('/[a-z0-9]+/', Str::remove("'", $withoutArguments), $words);

        $first = array_slice($words[0], 0, $wordCount);

        if ($first === []) {
            return 'text';
        }

        return implode('_', $first);
    }
}
