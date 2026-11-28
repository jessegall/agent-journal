<?php

declare(strict_types=1);

namespace App\Bus\Attributes;

use App\Bus\Contracts\Command;
use App\Support\ActorReference;
use Attribute;

/**
 * A command whose receipt has a partition of its own inside the request's key, made from the admitted values of the
 * properties named: two such commands of one request keep distinct receipts, a nested one has its own, and the
 * request's key itself never changes. A property left out, such as a title, does not part the receipt.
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
        $values = array_map(fn (string $property): mixed => self::plain($command->{$property}), $this->properties);

        return $command::class.':'.json_encode($values, JSON_THROW_ON_ERROR);
    }

    private static function plain(mixed $value): mixed
    {
        if ($value instanceof ActorReference) {
            return $value->text();
        }

        if (is_array($value)) {
            return array_map(self::plain(...), $value);
        }

        return $value;
    }
}
