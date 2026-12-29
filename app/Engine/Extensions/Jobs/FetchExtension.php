<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Extensions\ExtensionLook;
use App\Engine\Git\Dto\RepositoryLink;
use App\Engine\Git\Exceptions\RepositoryRefused;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Fetches an extension from its link and keeps what the look at it gave.
 */
final readonly class FetchExtension implements Job, ShouldQueue
{
    /**
     * @param  string  $link
     * @param  string  $actorId
     * @param  Option<string>  $version  a tag or a commit
     */
    public function __construct(
        public string $link,
        public string $actorId,
        public Option $version = new None(),
    ) {}

    public function handle(ExtensionLook $look, CommandBus $commands): void
    {
        foreach (RepositoryLink::read($this->link) as $link) {
            try {
                $command = $look->lookAt($link, $this->actorId, $this->version);
            } catch (RepositoryRefused $refused) {
                report($refused);

                return;
            }

            $commands->dispatch($command);
        }
    }
}
