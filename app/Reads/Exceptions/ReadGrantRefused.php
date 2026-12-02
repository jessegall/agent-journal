<?php

declare(strict_types=1);

namespace App\Reads\Exceptions;

use App\Engine\Enums\RefusalCode;
use App\Sharing\Contracts\Refusals\CodedRefusal;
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
