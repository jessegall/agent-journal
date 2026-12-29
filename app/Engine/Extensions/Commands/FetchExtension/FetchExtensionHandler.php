<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Commands\FetchExtension;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Extensions\Data\FetchExtensionData;
use App\Engine\Extensions\Jobs\FetchExtension;
use App\Engine\Git\Dto\RepositoryLink;
use App\Engine\Git\Exceptions\RepositoryLinkRefused;
use Generator;

#[Handles(FetchExtensionCommand::class)]
final readonly class FetchExtensionHandler extends CommandHandler
{
    /**
     * Refuses a link that cannot be read at once; the fetch itself runs after the commit.
     *
     * @param  FetchExtensionCommand  $command
     * @param  FetchExtensionData  $data
     * @return Generator<int, FetchExtension, mixed, null>
     */
    public function handle(FetchExtensionCommand $command, FetchExtensionData $data): Generator
    {
        RepositoryLink::read($data->link)->getOrThrow(RepositoryLinkRefused::unreadable());

        yield new FetchExtension($data->link, $command->authenticatedActorId, $data->version);

        return null;
    }
}
