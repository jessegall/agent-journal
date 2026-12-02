<?php

declare(strict_types=1);

namespace App\Support\Reads\Exceptions;

use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\States\Engine\Enums\RefusalCode;
use RuntimeException;

final class ReadGrantRefused extends RuntimeException implements CodedRefusal
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::Forbidden;
    }
}
