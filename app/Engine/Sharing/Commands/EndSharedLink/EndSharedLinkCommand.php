<?php

declare(strict_types=1);

namespace App\Engine\Sharing\Commands\EndSharedLink;

use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Records\Data\SharedLinkEndData;
use App\Engine\Records\RecordReference;

/**
 * Ends the public link of a record, as the person saw it.
 *
 * @extends Command<SharedLinkEndData>
 */
final readonly class EndSharedLinkCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public RecordReference $record, public int $generation) {}
}
