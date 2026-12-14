<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Commands\CreateRemovedText;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Publishing\Data\CreateRemovedTextData;
use App\Engine\Publishing\Models\RemovedText;

#[Handles(CreateRemovedTextCommand::class)]
final readonly class CreateRemovedTextHandler extends CommandHandler
{
    /**
     * Creates the record of the removal.
     */
    public function handle(Actor $actor, CreateRemovedTextData $data): RemovedText
    {
        return RemovedText::create($actor, $data);
    }
}
