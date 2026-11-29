<?php

declare(strict_types=1);

namespace App\Projects\Exceptions;

use App\Concerns\RendersRefusal;
use App\Contracts\Refusals\CodedRefusal;
use App\Engine\Enums\RefusalCode;
use App\Exceptions\Concerns\ThrowsLater;
use RuntimeException;
use Throwable;

/**
 * A recovery that returns nothing: an unknown installation secret, another host's installation secret, a revoked host or a call that is not
 * signed rightly all answer alike, so the answer never says which.
 */
final class BindingUnrecoverable extends RuntimeException implements CodedRefusal
{
    use RendersRefusal;

    /**
     * @use ThrowsLater<BindingUnrecoverable>
     */
    use ThrowsLater;

    public static function generic(Throwable|null $cause = null): self
    {
        return new self('This connection cannot be recovered.', previous: $cause);
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::RecordUnavailable;
    }

    protected function status(): int
    {
        return 404;
    }
}
