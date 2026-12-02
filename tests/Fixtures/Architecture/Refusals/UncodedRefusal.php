<?php

declare(strict_types=1);

namespace Tests\Fixtures\Architecture\Refusals;

use App\Sharing\Concerns\RendersRefusal;
use App\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * Renders a refusal without declaring itself a coded one; the coded refusal test must find it.
 */
final class UncodedRefusal extends RuntimeException
{
    use RendersRefusal;

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::Conflict;
    }

    protected function status(): int
    {
        return 409;
    }
}
