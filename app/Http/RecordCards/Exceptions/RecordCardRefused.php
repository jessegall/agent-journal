<?php

declare(strict_types=1);

namespace App\Http\RecordCards\Exceptions;

use LogicException;

/**
 * A domain registered a card for a model that has one.
 */
final class RecordCardRefused extends LogicException
{
    /**
     * Two classes make the card of the same model.
     */
    public static function alreadyRegistered(string $recordClass, string $registered, string $card): self
    {
        return new self("{$card} is registered as the card of {$recordClass}, which {$registered} is already.");
    }
}
