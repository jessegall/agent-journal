<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Sharing\Concerns\RendersRefusal;
use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use App\Deprecated\States\Engine\Enums\RefusalCode;
use InvalidArgumentException;

/**
 * A reader definition breaks its own grammar or limits; it is refused before it reads any output.
 *
 * @deprecated
 */
final class ReaderDefinitionInvalid extends InvalidArgumentException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    public static function placeholder(string $placeholder): self
    {
        return new self(
            "The placeholder '{$placeholder}' is not of the form {name:int}, {name:word}, {name:rest} or {name:text}.",
        );
    }

    public static function summaryMissing(): self
    {
        return new self('A reader definition field is missing: rules needs the summary rule its contract requires.');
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
