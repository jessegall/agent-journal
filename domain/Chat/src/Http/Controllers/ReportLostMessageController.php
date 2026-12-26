<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use Domain\Chat\Http\Requests\LostMessageRequest;
use Illuminate\Http\Response;
use Psr\Log\LoggerInterface;

/**
 * Writes in the system log that a message a page sent did not arrive, which the app itself never sees.
 */
final readonly class ReportLostMessageController
{
    public function __construct(private LoggerInterface $log) {}

    /**
     * Logs what is known of the send, without a word of the message, and answers with no content.
     */
    public function __invoke(LostMessageRequest $request): Response
    {
        $this->log->warning('A message sent from a page did not arrive', [
            'chat' => $request->recordId(),
            ...$request->facts(),
        ]);

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
