<?php

declare(strict_types=1);

namespace App\Records\Commands\RemoveLinks;

use App\Bus\Attributes\HandledBy;
use App\Records\RecordCommand;

/**
 * Removes links one at a time, each raising its own fact. Only unlinking two records and pruning models run it.
 *
 * @extends RecordCommand<null>
 */
#[HandledBy(RemoveLinksHandler::class)]
final readonly class RemoveLinksCommand extends RecordCommand
{
    /**
     * @param  list<string>  $linkIds
     */
    public function __construct(public array $linkIds) {}
}
