<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Sharing\Concerns\RendersRefusal;
use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use App\Deprecated\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * A gateway made the default before it is ready to open: there is no automatic default and no silent fallback.
 *
 * @deprecated
 */
final class GatewayNotSetUp extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    /**
     * @param  list<string>  $problems
     */
    public static function forDefault(string $gatewayKey, array $problems): self
    {
        return new self("The {$gatewayKey} gateway is not ready to be the default: ".implode(' ', $problems));
    }

    protected function status(): int
    {
        return 422;
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::Unavailable;
    }
}
