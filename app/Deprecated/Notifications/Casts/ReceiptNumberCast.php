<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Casts;

use App\Deprecated\Notifications\Dtos\NotificationWatermark;
use Illuminate\Validation\ValidationException;
use Spatie\LaravelData\Casts\Cast;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataProperty;

/**
 * Reads a receipt number from the decimal text or integer a request sent, refusing anything else on its field.
 *
 * @deprecated
 */
final class ReceiptNumberCast implements Cast
{
    /**
     * @param  array<string, mixed>  $properties
     * @param  CreationContext<Data>  $context
     *
     * @throws ValidationException
     */
    public function cast(DataProperty $property, mixed $value, array $properties, CreationContext $context): int
    {
        return NotificationWatermark::parseThrough($value);
    }
}
