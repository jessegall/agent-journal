<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Controllers;

use Domain\Core\Inboxes\Contracts\UploadContract;
use Domain\JournalLinks\Http\ContractRefused;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Support\WaitingFileReader;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Gives the other journal of a link a file of a message it does not have yet; any other file is not there for it.
 */
final readonly class GiveLinkFileController
{
    public function __construct(private WaitingFileReader $files) {}

    /**
     * Answers with the file as a download.
     */
    public function __invoke(string $link, string $file): StreamedResponse
    {
        $journalLink = JournalLink::query()->findOrFail($link);

        return $this->files->find($journalLink, $file)
            ->filter(static fn (UploadContract $upload): bool => $upload->isStored())
            ->getOrThrow(ContractRefused::unknownFile())
            ->download();
    }
}
