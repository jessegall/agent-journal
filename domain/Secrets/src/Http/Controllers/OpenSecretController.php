<?php

declare(strict_types=1);

namespace Domain\Secrets\Http\Controllers;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Shell\Contracts\SegmentOwnerReader;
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
    /**
     * The header that names the segment or process whose command wants the value.
     */
    private const string SEGMENT_HEADER = 'Journal-Segment';

    public function __construct(
        private SecretStorage $secrets,
        private InboxesApi $inboxes,
        private ActorResolver $actors,
        private SegmentOwnerReader $segments,
    ) {}

    /**
     * The value as plain text; not found for an agent that was not given the token.
     */
    public function __invoke(Request $request, string $secretId): Response
    {
        $segmentId = (string) $request->header(self::SEGMENT_HEADER);
        $agentId = $this->segments->ownerOf($segmentId, (string) $request->bearerToken());
        $secret = Secret::query()->findOrFail($secretId);

        $isAllowed = $agentId->filter(fn (string $actorId): bool => $this->wasGivenTo($secret, $actorId))->isDefined();

        if (! $isAllowed) {
            return new Response(status: Response::HTTP_NOT_FOUND);
        }

        return new Response($secret->openWith($this->secrets), Response::HTTP_OK, [
            'Content-Type' => 'text/plain',
            'Cache-Control' => 'no-store',
        ]);
    }

    /**
     * Whether the owner put the token of the secret in a chat of the agent.
     */
    private function wasGivenTo(Secret $secret, string $agentId): bool
    {
        $filters = MessageFilters::acrossInboxes()
            ->forActor($this->actors->actorOf($agentId))
            ->writtenWith($secret->actor_id, $secret->asResource()->token())
            ->first(1);

        return $this->inboxes->messageHeaders($filters)->isNotEmpty();
    }
}
