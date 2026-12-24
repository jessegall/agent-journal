<?php

declare(strict_types=1);

namespace Domain\Secrets\Http\Controllers;

use App\Engine\Options\Option;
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

    /**
     * What each answer says of itself.
     *
     * @var array<string, string>
     */
    private const array HEADERS = [
        'Content-Type' => 'text/plain',
        'Cache-Control' => 'no-store',
    ];

    public function __construct(
        private SecretStorage $secrets,
        private SegmentOwnerReader $segments,
        private SecretAccess $access,
    ) {}

    /**
     * The value as plain text; refused, with what the agent can do about it, for one that was not given the token.
     */
    public function __invoke(SecretOpenRequest $request, string $secretId): Response
    {
        $segmentId = (string) $request->header(self::SEGMENT_HEADER);
        $agentId = $this->segments->ownerOf($segmentId, (string) $request->bearerToken());
        $secrets = Secret::query()->whereKey($secretId)->option();

        foreach ($secrets->filter(fn (Secret $secret): bool => $this->isOpenTo($secret, $agentId)) as $secret) {
            return new Response($secret->openWith($this->secrets), Response::HTTP_OK, self::HEADERS);
        }

        $refusal = __('secrets.prompts.closed', ['token' => "[[secret:{$secretId}]]"]);

        return new Response($refusal, Response::HTTP_FORBIDDEN, self::HEADERS);
    }

    /**
     * The value for a wrapper of before, which put the kind of the token in front of the id.
     *
     * @deprecated until every terminal opened before 24 December 2026 is closed
     */
    public function ofNamedToken(SecretOpenRequest $request, string $kind, string $secretId): Response
    {
        return $this($request, $secretId);
    }

    /**
     * Whether the command belongs to an agent that may use the secret.
     *
     * @param  Secret  $secret
     * @param  Option<string>  $agentId
     */
    private function isOpenTo(Secret $secret, Option $agentId): bool
    {
        return $agentId->filter($this->access->isOpenTo($secret, ?))->isDefined();
    }
}
