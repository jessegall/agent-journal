<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use Domain\Integrations\Enums\ManifestProblem;
use Domain\Integrations\Exceptions\ManifestRefused;

/**
 * Walks the JSON of a service file once and refuses a name written with an escape, or written twice in one object,
 * which decoding would hide.
 */
final class ManifestNameScanner
{
    /**
     * The open objects and lists, innermost last: the names an object holds so far, or none for a list.
     *
     * @var list<list<string>|null>
     */
    private array $open = [];

    /**
     * Whether the next string is a name.
     */
    private bool $isNameNext = false;

    public function __construct(private readonly string $text) {}

    /**
     * Walks the whole text, refusing it at the first name that breaks the rule.
     */
    public function scan(): void
    {
        $length = strlen($this->text);
        $position = 0;

        while ($position < $length) {
            $position = match ($this->text[$position]) {
                '{' => $this->openObject($position),
                '[' => $this->openList($position),
                '}', ']' => $this->close($position),
                ',' => $this->separate($position),
                '"' => $this->readString($position),
                default => $position + 1,
            };
        }
    }

    /**
     * Opens an object, whose first string is a name; gives the next position.
     */
    private function openObject(int $position): int
    {
        $this->open[] = [];

        $this->isNameNext = true;

        return $position + 1;
    }

    /**
     * Opens a list; gives the next position.
     */
    private function openList(int $position): int
    {
        $this->open[] = null;

        return $position + 1;
    }

    /**
     * Closes the innermost object or list; gives the next position.
     */
    private function close(int $position): int
    {
        array_pop($this->open);

        return $position + 1;
    }

    /**
     * Moves to the next item, which in an object starts with a name; gives the next position.
     */
    private function separate(int $position): int
    {
        $this->isNameNext = $this->isInObject();

        return $position + 1;
    }

    /**
     * Reads the string that starts at the position, keeping it when it is a name; gives the position after it.
     */
    private function readString(int $opening): int
    {
        $closing = $opening + 1;

        while ($this->text[$closing] !== '"') {
            $closing += $this->text[$closing] === '\\' ? 2 : 1;
        }

        if ($this->isNameNext && $this->isInObject()) {
            $name = substr($this->text, $opening + 1, $closing - $opening - 1);

            $names = $this->namesWith($name);

            array_pop($this->open);

            $this->open[] = $names;

            $this->isNameNext = false;
        }

        return $closing + 1;
    }

    /**
     * The names of the innermost object with one more, refused when it is escaped or already there.
     *
     * @param  string  $name
     * @return list<string>
     */
    private function namesWith(string $name): array
    {
        $names = $this->innermostNames();

        if (str_contains($name, '\\')) {
            throw ManifestRefused::at('document', ManifestProblem::EscapedName);
        }

        if (in_array($name, $names, true)) {
            throw ManifestRefused::at($name, ManifestProblem::RepeatedName);
        }

        return [
            ...$names,
            $name,
        ];
    }

    /**
     * Whether the innermost open value is an object.
     */
    private function isInObject(): bool
    {
        return $this->open !== [] && $this->open[array_key_last($this->open)] !== null;
    }

    /**
     * The names the innermost open object holds so far; none when it is a list or nothing is open.
     *
     * @return list<string>
     */
    private function innermostNames(): array
    {
        if ($this->open === []) {
            return [];
        }

        return $this->open[array_key_last($this->open)] ?? [];
    }
}
