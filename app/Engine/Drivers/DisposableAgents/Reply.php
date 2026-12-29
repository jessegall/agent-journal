<?php

declare(strict_types=1);

namespace App\Engine\Drivers\DisposableAgents;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\DisposableAgents\Shapes\ObjectShape;
use App\Engine\Options\Option;

/**
 * The shape of a disposable agent's reply: its public properties, with their validation, are what the agent must give.
 */
abstract class Reply extends JournalDto
{
    /**
     * The JSON schema of the properties.
     *
     * @return array<string, mixed>
     */
    final public static function schema(): array
    {
        return ObjectShape::of(static::class)->schema()->toArray();
    }

    /**
     * The reply with the values; none when one of them is not what the schema asks for or breaks its validation:
     * nothing is made of a value that is almost right.
     *
     * @param  array<array-key, mixed>  $values
     * @return Option<static>
     */
    final public static function ofValues(array $values): Option
    {
        $isAccepted = ObjectShape::of(static::class)->accepts($values);

        return Option::when($isAccepted, static fn (): static => static::from($values));
    }
}
