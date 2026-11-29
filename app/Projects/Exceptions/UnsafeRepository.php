<?php

declare(strict_types=1);

namespace App\Projects\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Concerns\RendersRefusal;
use App\Contracts\Refusals\CodedRefusal;
use App\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * A repository address the journal will not clone from, by its category alone: the reason never repeats the address,
 * so a credential in it is never echoed.
 */
final class UnsafeRepository extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    public static function notHttps(): self
    {
        return new self('Only a public https address of a Git repository can be loaded.');
    }

    public static function carriesCredentials(): self
    {
        return new self('The address carries a sign-in: give the public address without it.');
    }

    public static function notPublic(): self
    {
        return new self('The address leads to a private, local or unknown network.');
    }

    public static function tooManyOpen(int $most): self
    {
        return new self("At most {$most} projects load from Git at once: wait for one to finish.");
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::InvalidInput;
    }

    protected function status(): int
    {
        return 422;
    }
}
