<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Commands\FetchExtensionUpdate;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Extensions\Exceptions\ExtensionInstallRefused;
use App\Engine\Extensions\Jobs\FetchExtension;
use App\Engine\Extensions\Jobs\NoteExtensionLookup;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Extensions\Models\ExtensionVersion;
use App\Engine\Options\Some;
use Generator;

#[Handles(FetchExtensionUpdateCommand::class)]
final readonly class FetchExtensionUpdateHandler extends CommandHandler
{
    /**
     * Fetches what the last look found newer, with the accounts it was installed with; refused when nothing is newer.
     *
     * @param  FetchExtensionUpdateCommand  $command
     * @param  Extension  $extension
     * @return Generator<int, NoteExtensionLookup|FetchExtension, mixed, null>
     */
    public function handle(FetchExtensionUpdateCommand $command, Extension $extension): Generator
    {
        $installed = $extension->installedVersion()
            ->filter(static fn (ExtensionVersion $version): bool => $extension->hasNewerThan($version->commit))
            ->getOrThrow(ExtensionInstallRefused::nothingNewer());

        $link = $installed->followed_branch
            ->map(static fn (string $branch): string => "{$extension->address}/tree/{$branch}")
            ->getOrElse($extension->address);

        $actorId = $command->authenticatedActorId;
        $readsAs = $installed->readerActorId($extension);

        yield new NoteExtensionLookup($link, $actorId, $command->asked);

        yield new FetchExtension(
            $link,
            $actorId,
            $extension->newestRevision(),
            new Some($command->asked),
            $installed->read_account_id,
            new Some($readsAs),
        );

        return null;
    }
}
