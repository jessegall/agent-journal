<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\BlankStrings;

use App\Engine\Options\Option;
use App\Engine\Options\None;
use App\Engine\Options\Some;

/**
 * A shelf with a label that may have a prefix, a note that may be missing and a header line.
 */
final class Shelf
{
    /**
     * @param  Option<string>  $note
     */
    public function __construct(
        private readonly Option $note = new None(),
    ) {}

    public static function noted(): self
    {
        return new self(new Some('Fragile'));
    }

    public static function bare(): self
    {
        return new self();
    }

    public function label(string $name): string
    {
        return $this->prefixed($name, new Some('Top: ')).$this->prefixed($name);
    }

    public function plain(string $name): string
    {
        return $this->prefixed($name);
    }

    /**
     * The name after its prefix.
     *
     * @param  Option<string>  $prefix
     */
    private function prefixed(string $name, Option $prefix = new None()): string
    {
        if ($prefix->isEmpty()) {
            return $name;
        }

        return $prefix->get().$name;
    }

    public function noteLine(): string
    {
        return $this->note->isDefined() ? "Note: {$this->note->get()}" : 'No note';
    }

    public function hasLongNote(): bool
    {
        return $this->note->isDefined() && strlen($this->note->get()) > 20;
    }

    /**
     * The line under the shelf's header.
     *
     * @param  Option<string>  $line
     * @return Option<string>
     */
    public static function header(Option $line = new None()): Option
    {
        return $line;
    }

    /**
     * @return list<Option<string>>
     */
    public static function headers(): array
    {
        return [
            self::header(new Some('Second shelf')),
            self::header(),
        ];
    }

    public function joined(array $parts): string
    {
        return implode($parts);
    }
}
