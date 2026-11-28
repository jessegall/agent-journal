<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Agents\Commands\StartAgent\StartAgentCommand;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\RequestKey;
use App\Contracts\Events\Listener;
use App\Events\Sessions\AgentImageRefused;
use App\Hosts\LocalAgentArchive;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\Str;

/**
 * In local development only: a start refused for an unverified agent image whose image is exactly the one the local
 * build archived records that image, as the build would have, and starts again under a new request; on a server, or
 * for any other image, the refusal stands.
 */
final readonly class HealLocalAgentImage implements Listener
{
    public function __construct(
        private Repository $config,
        private LocalAgentArchive $archive,
        private CommandBus $commands,
        private RequestKey $keys,
    ) {}

    public function handle(AgentImageRefused $event): void
    {
        if ($this->config->get('app.env') !== 'local' || ! $this->archive->holds($event->imageReference)) {
            return;
        }

        if (! $this->archive->record()) {
            return;
        }

        $requestId = strtolower((string) Str::ulid());

        $this->keys->independently(
            $requestId,
            fn () => $this->commands->run(new StartAgentCommand($event->request->again($requestId))),
        );
    }
}
