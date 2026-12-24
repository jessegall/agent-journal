<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Controllers;

use Domain\JournalLinks\Http\ContractRefused;
use Domain\JournalLinks\Http\Requests\JournalLinkFileRequest;
use Domain\JournalLinks\Support\LinkFileStore;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Response;

/**
 * Keeps a file the other journal of a link gives, until it sends the message the file belongs to.
 */
final readonly class KeepLinkFileController
{
    public function __construct(private LinkFileStore $held, private Filesystem $files) {}

    /**
     * Takes the file, unless the link brought in too much today.
     */
    public function __invoke(JournalLinkFileRequest $request, string $link): Response
    {
        $file = $request->sentFile();

        if (! $this->held->isBelowDailyLimit($link, (int) $file->getSize())) {
            throw ContractRefused::tooLarge();
        }

        $this->held->keep($link, $request->fileId(), $this->files->copy($file->path(), ?));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
