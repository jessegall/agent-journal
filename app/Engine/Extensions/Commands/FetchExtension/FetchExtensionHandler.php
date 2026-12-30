<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Commands\FetchExtension;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Extensions\Data\FetchExtensionData;
use App\Engine\Extensions\Jobs\FetchExtension;
use App\Engine\Extensions\Jobs\NoteExtensionLookup;
use App\Engine\Git\Dto\RepositoryLink;
use App\Engine\Git\Exceptions\RepositoryLinkRefused;
use App\Engine\Options\Some;
use Generator;
use Illuminate\Support\Str;

#[Handles(FetchExtensionCommand::class)]
final readonly class FetchExtensionHandler extends CommandHandler
{
    /**
     * Refuses a link that cannot be read at once; the fetch itself runs after the commit.
     *
     * @param  FetchExtensionCommand  $command
     * @param  FetchExtensionData  $data
     * @return Generator<int, NoteExtensionLookup|FetchExtension, mixed, null>
     */
    public function handle(FetchExtensionCommand $command, FetchExtensionData $data): Generator
    {
        $link = RepositoryLink::read($data->link)->getOrThrow(RepositoryLinkRefused::unreadable());

        $asked = $data->asked->getOrElse((string) Str::ulid());

        yield new NoteExtensionLookup($data->link, $command->authenticatedActorId, $asked);

        yield new FetchExtension(
            $data->link,
            $command->authenticatedActorId,
            $data->version,
            new Some($asked),
            $data->account,
        );

        return null;
    }
}
