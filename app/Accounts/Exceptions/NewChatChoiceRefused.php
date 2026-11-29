<?php

declare(strict_types=1);

namespace App\Accounts\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Concerns\RendersRefusal;
use App\Contracts\Refusals\CodedRefusal;
use App\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * A model or effort for new chats that the account's driver does not offer.
 */
final class NewChatChoiceRefused extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    public static function unknownModel(string $driver, string $model): self
    {
        return new self("The driver {$driver} offers no model {$model}.");
    }

    public static function unknownEffort(string $driver, string $effort): self
    {
        return new self("The driver {$driver} offers no effort {$effort}.");
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::InvalidInput;
    }

    protected function status(): int
    {
        return 422;
    }
}
