<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Records\Exceptions\ShareBudgetExceeded;
use App\Deprecated\Sharing\Concerns\RendersRefusal;
use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use App\Deprecated\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * Finding what a share of this root could include would pass the preview's budget.
 *
 * @deprecated
 */
final class ShareScopeTooLarge extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    public static function because(ShareBudgetExceeded $exceeded): self
    {
        return new self(
            sprintf(
                'This record links to too much to preview at once: %s Share a record with fewer links, or remove links you do not want to publish.',
                $exceeded->getMessage(),
            ),
            previous: $exceeded,
        );
    }

    protected function status(): int
    {
        return 422;
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::InvalidInput;
    }
}
