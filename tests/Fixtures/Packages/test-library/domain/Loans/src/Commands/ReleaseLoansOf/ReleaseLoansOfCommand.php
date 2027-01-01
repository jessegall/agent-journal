<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Commands\ReleaseLoansOf;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Command;

/**
 * Frees the loans an agent that is gone had, or only those it did not work on yet; gives the ids of those it freed.
 *
 * @extends Command<list<string>>
 */
#[InternalCommand]
#[Atomic]
final readonly class ReleaseLoansOfCommand extends Command
{
    public function __construct(public string $actorId, public bool $isUntouchedOnly = false) {}
}
