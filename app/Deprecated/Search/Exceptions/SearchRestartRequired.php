<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Sharing\Concerns\RendersRefusal;
use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use App\Deprecated\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * A search position of this caller that is gone: expired, evicted or from an older search contract. The caller
 * starts a fresh search with its own words.
 *
 * @deprecated
 */
final class SearchRestartRequired extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    public static function expired(): self
    {
        return new self('This search expired or was set aside; search again with fresh words.');
    }

    protected function status(): int
    {
        return 410;
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::StaleContinuation;
    }
}
