<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use App\Deprecated\States\Engine\Enums\RefusalCode;
use RuntimeException;

final class NoteQuotaReached extends RuntimeException implements CodedRefusal, CommandRefusal
{
    public static function forCaller(): self
    {
        return new self('The note quota is full.');
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::Conflict;
    }
}
