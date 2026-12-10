<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Exceptions;

use App\Deprecated\Accounts\Enums\SignInMethod;
use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Sharing\Concerns\RendersRefusal;
use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use App\Deprecated\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * A sign-in the journal cannot run: a method the driver does not offer, or an answer for a sign-in that waits for none.
 *
 * @deprecated
 */
final class SignInRefused extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    public static function methodUnavailable(string $driverName, SignInMethod $method): self
    {
        return new self("{$driverName} has no {$method->value} sign-in.");
    }

    public static function notWaiting(string $attemptId): self
    {
        return new self("Sign-in {$attemptId} waits for no answer now.");
    }

    public static function anotherMethod(string $attemptId): self
    {
        return new self("Sign-in {$attemptId} is already waiting. Finish or cancel it first.");
    }

    public static function containerDoesNotMatch(string $attemptId): self
    {
        return new self("The sign-in container for {$attemptId} belongs to another operation.");
    }

    public static function changedReply(string $attemptId): self
    {
        return new self("Sign-in {$attemptId} already has a different reply. Cancel it and start again.");
    }

    protected function status(): int
    {
        return 409;
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::StateBlocked;
    }
}
