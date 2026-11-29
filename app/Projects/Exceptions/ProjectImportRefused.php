<?php

declare(strict_types=1);

namespace App\Projects\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Concerns\RendersRefusal;
use App\Contracts\Refusals\CodedRefusal;
use App\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * An import that cannot go on as asked: its request key names another repository or host, a completion is of an
 * attempt no longer current, or a retry of an import that did not fail.
 */
final class ProjectImportRefused extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    public function __construct(string $message, private readonly RefusalCode $refusalCode = RefusalCode::Conflict)
    {
        parent::__construct($message);
    }

    public static function keyReused(string $requestKey): self
    {
        return new self("The request key {$requestKey} was used for another import.", RefusalCode::RequestKeyConflict);
    }

    public static function obsoleteAttempt(string $importId, int $attempt): self
    {
        return new self("Attempt {$attempt} of import {$importId} is no longer the current one.");
    }

    public static function notFailed(string $importId): self
    {
        return new self("Import {$importId} did not fail, so it is not tried again.", RefusalCode::StateBlocked);
    }

    public static function notTheOwners(string $importId): self
    {
        return new self("Import {$importId} is not one of yours to try again.", RefusalCode::Forbidden);
    }

    public function refusalCode(): RefusalCode
    {
        return $this->refusalCode;
    }

    protected function status(): int
    {
        return 409;
    }
}
