<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Controllers;

use Domain\Instructions\Http\Requests\InstructionRequest;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Http\Response;

/**
 * Sends a piece of instructions as a Markdown file named after it.
 */
final readonly class DownloadUserInstructionController
{
    public function __construct(private ResponseFactory $responses) {}

    /**
     * The piece's Markdown as a file to save.
     */
    public function __invoke(InstructionRequest $request): Response
    {
        $instruction = $request->record();
        $disposition = "attachment; filename=\"{$instruction->fileName()}\"";

        return $this->responses->make($instruction->body, 200, [
            'Content-Type' => 'text/markdown; charset=UTF-8',
            'Content-Disposition' => $disposition,
        ]);
    }
}
