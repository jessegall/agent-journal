<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Sharing\Concerns\RendersRefusal;
use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use App\Deprecated\States\Engine\Enums\RefusalCode;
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
