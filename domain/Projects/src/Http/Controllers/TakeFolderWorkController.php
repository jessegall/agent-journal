<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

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
    public function __construct(private FolderWorkQueue $queue) {}

    /**
     * The command with its input, given once, or no content.
     */
    public function __invoke(FolderWorkNextRequest $request): JsonResponse|Response
    {
        $keyDigest = $request->keyDigest();
        $work = $this->queue->take($keyDigest);

        return $work->map(self::responseOf(...))->getOrElse(new Response(status: Response::HTTP_NO_CONTENT));
    }

    /**
     * What the machine needs to run the command.
     */
    private static function responseOf(FolderWorkData $work): JsonResponse
    {
        $input = $work->input->map(static fn (string $text): array => ['input' => $text]);

        return new JsonResponse([
            'id' => $work->id,
            'command' => $work->command,
            ...$input->getOrElse([]),
        ]);
    }
}
