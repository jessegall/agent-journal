<?php

declare(strict_types=1);

namespace Domain\Secrets\Http\Controllers;

use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Shell\Contracts\SegmentOwnerReader;
use Domain\Secrets\Http\Requests\SecretOpenRequest;
use Domain\Secrets\Models\Secret;
use Domain\Secrets\Support\SecretAccess;
use Illuminate\Http\Response;

/**
 * Gives the value of a secret to the program that runs an agent's command, which fills it in and masks it. The token in
 * a message is the permission: its owner put it in a chat the agent takes part in, or shared the secret with the agent.
 */
final readonly class OpenSecretController
{
    /**
     * The header that names the segment or process whose command wants the value.
     */
    private const string SEGMENT_HEADER = 'Journal-Segment';

    public function __construct(
        private SecretStorage $secrets,
        private SegmentOwnerReader $segments,
        private SecretAccess $access,
    ) {}

    /**
     * The value as plain text; not found for an agent that was not given the token.
     */
    public function __invoke(SecretOpenRequest $request, string $secretId): Response
    {
        $segmentId = (string) $request->header(self::SEGMENT_HEADER);
        $agentId = $this->segments->ownerOf($segmentId, (string) $request->bearerToken());
        $secret = Secret::query()->findOrFail($secretId);

        $isAllowed = $agentId->filter($this->access->isOpenTo($secret, ?))->isDefined();

        if (! $isAllowed) {
            return new Response(status: Response::HTTP_NOT_FOUND);
        }

        return new Response($secret->openWith($this->secrets), Response::HTTP_OK, [
            'Content-Type' => 'text/plain',
            'Cache-Control' => 'no-store',
        ]);
    }
}
