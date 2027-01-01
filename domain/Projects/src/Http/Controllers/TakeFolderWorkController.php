<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Settings\Contracts\InstallationId;
use Domain\Projects\Contracts\FolderServiceNews;
use Domain\Projects\Data\FolderWorkData;
use Domain\Projects\Http\Requests\FolderWorkNextRequest;
use Domain\Projects\Support\FolderWorkQueue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Gives a machine the next command of an agent for its folder.
 */
final readonly class TakeFolderWorkController
{
    public function __construct(
        private FolderWorkQueue $queue,
        private Journal $journal,
        private InstallationId $installation,
    ) {}

    /**
     * The command with its input, given once, or no content.
     */
    public function __invoke(FolderWorkNextRequest $request): JsonResponse|Response
    {
        $keyDigest = $request->keyDigest();
        $work = $this->queue->take($keyDigest);

        $response = $work->map($this->responseOf(...))->getOrElse(new Response(status: Response::HTTP_NO_CONTENT));

        foreach ($this->journal->extensions()->implementing(FolderServiceNews::class)->make() as $news) {
            $response->headers->add($news->headersFor($request, $request->projectId()));
        }

        return $response;
    }

    /**
     * What the machine needs to run the command.
     */
    private function responseOf(FolderWorkData $work): JsonResponse
    {
        $input = $work->input->map(static fn (string $text): array => ['input' => $text]);

        return new JsonResponse([
            'id' => $work->id,
            'command' => $work->command,
            'installation' => $this->installation->value(),
            ...$input->getOrElse([]),
        ]);
    }
}
