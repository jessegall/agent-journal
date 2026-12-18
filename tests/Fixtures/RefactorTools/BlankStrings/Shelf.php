<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\BlankStrings;

use App\Engine\Options\Option;

/**
 * A shelf with a label that may have a prefix, a note that may be missing and a header line.
 */
final class Shelf
{
    public function __construct(
        private readonly string $note = '',
    ) {}

    public static function noted(): self
    {
        return new self('Fragile');
    }

    public static function bare(): self
    {
        return new self('');
    }

    public function label(string $name): string
    {
        return $this->prefixed($name, 'Top: ').$this->prefixed($name);
    }

    public function plain(string $name): string
    {
        return $this->prefixed($name, '');
    }

    /**
     * The name after its prefix.
     */
    private function prefixed(string $name, string $prefix = ''): string
    {
        if ($prefix === '') {
            return $name;
        }

        return $prefix.$name;
    }

    public function noteLine(): string
    {
        return $this->note !== '' ? "Note: {$this->note}" : 'No note';
    }

    public function hasLongNote(): bool
    {
        return $this->note !== '' && strlen($this->note) > 20;
    }

    /**
     * The line under the shelf's header.
     *
     * @param  string  $line
     * @return Option<string>
     */
    public static function header(string $line = ''): Option
    {
        return Option::fromValue($line, '');
    }

    /**
     * @return list<Option<string>>
     */
    public static function headers(): array
    {
        return [
            self::header('Second shelf'),
            self::header(),
        ];
    }

    public function joined(array $parts): string
    {
        return implode('', $parts);
    }
}
