<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Commands\FetchExtension;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Extensions\Data\FetchExtensionData;
use App\Engine\Extensions\Events\ExtensionFetchChanged;
use App\Engine\Extensions\ExtensionFetchNotes;
use App\Engine\Extensions\Jobs\FetchExtension;
use App\Engine\Git\Dto\RepositoryLink;
use App\Engine\Git\Exceptions\RepositoryLinkRefused;
use Generator;

#[Handles(FetchExtensionCommand::class)]
final readonly class FetchExtensionHandler extends CommandHandler
{
    public function __construct(private ExtensionFetchNotes $notes) {}

    /**
     * Refuses a link that cannot be read at once; the fetch itself runs after the commit.
     *
     * @param  FetchExtensionCommand  $command
     * @param  FetchExtensionData  $data
     * @return Generator<int, ExtensionFetchChanged|FetchExtension, mixed, null>
     */
    public function handle(FetchExtensionCommand $command, FetchExtensionData $data): Generator
    {
        $link = RepositoryLink::read($data->link)->getOrThrow(RepositoryLinkRefused::unreadable());

        $this->notes->looking($command->authenticatedActorId, $link, $data->asked);

        yield new ExtensionFetchChanged();

        yield new FetchExtension($data->link, $command->authenticatedActorId, $data->version, $data->asked);

        return null;
    }
}
