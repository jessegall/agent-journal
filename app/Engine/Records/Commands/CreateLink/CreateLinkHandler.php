<?php

declare(strict_types=1);

namespace App\Engine\Records\Commands\CreateLink;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\Models\Link;
use App\Engine\Records\RecordReference;

#[Handles(CreateLinkCommand::class)]
final readonly class CreateLinkHandler extends CommandHandler
{
    /**
     * Creates a link between the two records for the actor.
     */
    public function handle(CreateLinkCommand $command, Actor $actor): Link
    {
        $source = RecordReference::fromText($command->source);
        $target = RecordReference::fromText($command->target);

        return Link::create($actor, $source, $target, $command->keepsExisting);
    }
}
