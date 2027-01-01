<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Core\Inboxes\Http\Requests\SendUploadRequest;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Support\UploadSendLink;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\GoneHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

/**
 * Keeps a file an agent sends from its own folder, as that agent, and answers with the record it became.
 */
final readonly class SendUploadController
{
    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
        private UploadSendLink $link,
    ) {}

    /**
     * Stores the file; refused when the actor may no longer write there, used the address or sent too many today.
     */
    public function __invoke(SendUploadRequest $request): Response
    {
        Inbox::findById($request->inboxId())
            ->filter(static fn (Inbox $inbox): bool => $inbox->mayWrite($request->actorId()))
            ->getOrThrow(new NotFoundHttpException());

        // Taken after the file passed its checks, so one that was too large can be sent again.
        if (! $this->link->claim($request->once())) {
            throw new GoneHttpException();
        }

        if (! $this->link->takeDailyShare($request->actorId())) {
            throw new TooManyRequestsHttpException();
        }

        $data = CreateUploadData::new($request->sentFile());
        $command = new CreateUploadCommand($request->inboxId(), $data, expiresUnlessNamed: true);
        $send = fn () => $this->commands->dispatch($command);

        $upload = $this->current->actingAs($request->actorId(), $send);

        return new Response("upload:{$upload->id}\n", headers: ['Content-Type' => 'text/plain']);
    }
}
