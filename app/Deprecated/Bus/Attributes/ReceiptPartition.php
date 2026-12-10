<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Attributes;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Bus\Contracts\Command;
use Attribute;

/**
 * A command whose receipt has a partition of its own inside the request's key, made from the admitted values of the
 * properties named: two such commands of one request keep distinct receipts, a nested one has its own, and the
 * request's key itself never changes. A property left out, such as a title, does not part the receipt.
 *
 * @deprecated
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class ReceiptPartition
{
    /**
     * @param  list<string>  $properties
     */
    public function __construct(public array $properties) {}

    /**
     * The partition of this command: its class and the named properties' values, an actor as its text.
     *
     * @param  Command<mixed>  $command
     */
    public function of(Command $command): string
    {
        $values = array_map(fn (string $property) => self::plain($command->{$property}), $this->properties);

        return $command::class.':'.json_encode($values, JSON_THROW_ON_ERROR);
    }

    private static function plain(mixed $value): mixed
    {
        if (self::isActorReference($value)) {
            return $value->text();
        }

        if (self::isValueArray($value)) {
            return array_map(self::plain(...), $value);
        }

        return $value;
    }

    /** @phpstan-assert-if-true ActorReference $value */
    private static function isActorReference(mixed $value): bool
    {
        return $value instanceof ActorReference;
    }

    /** @phpstan-assert-if-true array<array-key, mixed> $value */
    private static function isValueArray(mixed $value): bool
    {
        return is_array($value);
    }
}
