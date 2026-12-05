<?php

declare(strict_types=1);

namespace App\Installation\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Installation\Commands\FactoryReset\FactoryResetCommand;
use App\Sharing\Concerns\RendersRefusal;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * A factory reset the owner did not confirm with the exact sentence.
 */
final class FactoryResetRefused extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    public static function notConfirmed(): self
    {
        return new self('Type "'.FactoryResetCommand::CONFIRMATION.'" to confirm the factory reset.');
    }

    protected function status(): int
    {
        return 422;
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::StateBlocked;
    }
}
