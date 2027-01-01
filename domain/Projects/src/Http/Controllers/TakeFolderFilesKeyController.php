<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\Option;
use Domain\Projects\Contracts\LinkedFolderReader;
use Domain\Projects\Dto\LinkedFolder;
use Domain\Projects\Http\Requests\ProjectLinkFilesRequest;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Gives the machine of a linked folder the key with which the program that reads the folder connects.
 */
final readonly class TakeFolderFilesKeyController
{
    public function __construct(private Journal $journal) {}

    /**
     * The key as text; not found while no program was started for the folder.
     */
    public function __invoke(ProjectLinkFilesRequest $request): Response
    {
        $folderKey = $request->folderKey();

        $key = $request->folder()
            ->flatMap($this->takeKey(?, $folderKey))
            ->getOrThrow(new NotFoundHttpException());

        return new Response("{$key}\n", headers: [
            'Content-Type' => 'text/plain',
            'Cache-Control' => 'no-store',
        ]);
    }

    /**
     * The key of the program that was started for the folder; none while none was.
     *
     * @param  LinkedFolder  $linked
     * @param  string  $folderKey
     * @return Option<string>
     */
    private function takeKey(LinkedFolder $linked, string $folderKey): Option
    {
        return $this->journal->extensions()
            ->implementing(LinkedFolderReader::class)
            ->makeFirst()
            ->flatMap(static fn (LinkedFolderReader $reader): Option => $reader->takeKey($linked, $folderKey));
    }
}
