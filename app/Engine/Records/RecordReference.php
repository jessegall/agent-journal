<?php

declare(strict_types=1);

namespace App\Engine\Records;

use App\Engine\Domains\RootModel;
use App\Engine\Records\Exceptions\RecordReferenceMalformed;

/**
 * A record of any domain named by its type and id, written type:id.
 */
final readonly class RecordReference
{
    private const string SEPARATOR = ':';

    public function __construct(public string $type, public string $id) {}

    /**
     * The reference a text such as task:01J... writes.
     */
    public static function fromText(string $text): self
    {
        $parts = explode(self::SEPARATOR, $text, 2);

        if (self::isNotTwoParts($parts)) {
            throw RecordReferenceMalformed::for($text);
        }

        return new self($parts[0], $parts[1]);
    }

    /**
     * The reference to the record.
     */
    public static function of(RootModel $record): self
    {
        return new self($record->getMorphClass(), (string) $record->getKey());
    }

    /**
     * The reference as text, type and id joined.
     */
    public function toText(): string
    {
        return $this->type.self::SEPARATOR.$this->id;
    }

    /**
     * Whether both references name the same record.
     */
    public function is(self $other): bool
    {
        return $this->type === $other->type && $this->id === $other->id;
    }

    /**
     * Whether the text did not split into a type and an id.
     *
     * @param  array<array-key, mixed>  $parts
     * @return bool
     */
    private static function isNotTwoParts(array $parts): bool
    {
        return count($parts) !== 2 || $parts[0] === '' || $parts[1] === '';
    }
}
