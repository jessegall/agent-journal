<?php

declare(strict_types=1);

namespace App\Bus\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Sharing\Concerns\RendersRefusal;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * A command would write a record outside the project its sender works in.
 *
 * @deprecated
 */
final class CrossProjectWrite extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    public static function forOwner(): self
    {
        return new self('An agent can only add things to its own project');
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::Forbidden;
    }

    protected function status(): int
    {
        return 403;
    }
}
