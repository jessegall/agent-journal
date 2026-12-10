<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Sharing\Concerns\RendersRefusal;
use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use App\Deprecated\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * A search handle that was not issued to this caller, or was changed: it reveals no words, hits or sources.
 *
 * @deprecated
 */
final class SearchHandleRefused extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    public static function make(): self
    {
        return new self('This search continuation is not yours to use; start a fresh search.');
    }

    protected function status(): int
    {
        return 403;
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::Forbidden;
    }
}
