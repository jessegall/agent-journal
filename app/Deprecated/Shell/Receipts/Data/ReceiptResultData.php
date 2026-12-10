<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Receipts\Data;

use App\Deprecated\Support\PlainValue;
use PhpOption\Option;
use Spatie\LaravelData\Data;

/**
 * The answer a receipted write got, as its receipt keeps it: the answer as a plain value a reader can show, and the
 * answer itself serialized, which a replay returns again.
 *
 * @deprecated
 */
final class ReceiptResultData extends Data
{
    public function __construct(
        public readonly mixed $value,
        public readonly string $php,
    ) {}

    public static function of(mixed $reply): self
    {
        $result = self::resultOf($reply);
        $value = PlainValue::of($result);
        $serialized = serialize($reply);

        return new self($value, base64_encode($serialized));
    }

    /**
     * The answer itself again.
     */
    public function reply(): mixed
    {
        $serialized = base64_decode($this->php);

        return unserialize($serialized);
    }

    /**
     * The reply as its handler gave it: the value an option holds, nothing for an empty one, else the reply itself.
     */
    private static function resultOf(mixed $reply): mixed
    {
        if ($reply instanceof Option) {
            return $reply->getOrElse(null);
        }

        return $reply;
    }
}
