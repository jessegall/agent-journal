<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\OpenScriptPage;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Scripts\Broadcasts\ScriptPageOpened;
use Domain\Scripts\Data\OpenScriptPageData;
use Illuminate\Contracts\Events\Dispatcher;

#[Handles(OpenScriptPageCommand::class)]
final readonly class OpenScriptPageHandler extends CommandHandler
{
    public function __construct(private Dispatcher $events) {}

    /**
     * Sends the address to the pages the user has open.
     */
    public function handle(Actor $actor, OpenScriptPageData $data): void
    {
        $this->events->dispatch(new ScriptPageOpened($actor->actorId(), $data->address));
    }
}
