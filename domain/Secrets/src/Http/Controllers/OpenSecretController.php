<?php

declare(strict_types=1);

namespace Domain\Secrets\Http\Controllers;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Secrets\Contracts\SecretStorage;
use App\Http\Middleware\ActAsDriverRun;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Secrets\Models\Secret;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Gives the value of a secret to the program that runs an agent's command, which fills it in and masks it. The token in
 * a message is the permission: its owner put it in a chat the agent takes part in.
 */
final readonly class OpenSecretController
{
    public function __construct(
        private SecretStorage $secrets,
        private InboxesApi $inboxes,
        private ActorResolver $actors,
    ) {}

    /**
     * The value as plain text; not found for an agent that was not given the token.
     */
    public function __invoke(Request $request, string $secretId): Response
    {
        $secret = Secret::query()->findOrFail($secretId);
        $agent = $this->actors->actorOf(ActAsDriverRun::runOf($request)->actor_id);

        $filters = MessageFilters::acrossInboxes()
            ->forActor($agent)
            ->writtenWith($secret->actor_id, $secret->asResource()->token())
            ->first(1);

        if ($this->inboxes->messageHeaders($filters)->isEmpty()) {
            return new Response(status: Response::HTTP_NOT_FOUND);
        }

        return new Response($secret->openWith($this->secrets), Response::HTTP_OK, [
            'Content-Type' => 'text/plain',
            'Cache-Control' => 'no-store',
        ]);
    }
}
