<?php

declare(strict_types=1);

namespace App\Projects\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Projects\Enums\LocationRefusal;
use App\Sharing\Concerns\RendersRefusal;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * A start location refused at the start: one the starter may not use reads as unavailable and names nothing of its
 * project; one it may use says why it cannot start there now.
 */
final class ProjectLocationRefused extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    public function __construct(public readonly LocationRefusal $reason)
    {
        parent::__construct($reason->text());
    }

    public static function because(LocationRefusal $reason): self
    {
        return new self($reason);
    }

    public static function inaccessible(): self
    {
        return new self(LocationRefusal::Unavailable);
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::Unavailable;
    }

    protected function status(): int
    {
        return 422;
    }
}
