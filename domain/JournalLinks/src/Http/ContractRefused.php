<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\JournalLinks\Exceptions\JournalLinkRefused;
use Domain\JournalLinks\Support\ContractVersion;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Override;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Thrown for a request of another journal that gets no answer. The status decides what that journal does next, and it
 * never gets more than that.
 */
final class ContractRefused extends HttpException implements Responsable
{
    /**
     * @param  int  $status
     * @param  list<int>  $speaks  the versions this journal speaks, for one that shares none
     * @param  Option<string>  $reason  why an invite or a link is over
     */
    private function __construct(
        int $status,
        private readonly array $speaks = [],
        private readonly Option $reason = new None(),
    ) {
        parent::__construct($status);
    }

    /**
     * A key that opens no link, or not this one; which of the two stays unnamed.
     */
    public static function wrongKey(): self
    {
        return new self(JsonResponse::HTTP_UNAUTHORIZED);
    }

    /**
     * A code no invite here was made with.
     */
    public static function unknownInvite(): self
    {
        return new self(JsonResponse::HTTP_NOT_FOUND);
    }

    /**
     * A file the other journal cannot request; whether there is one stays unnamed.
     */
    public static function unknownFile(): self
    {
        return new self(JsonResponse::HTTP_NOT_FOUND);
    }

    /**
     * An invite or a link that is over, for the reason the refusal names; or this journal has no room for another link,
     * so it may be requested again later.
     */
    public static function because(JournalLinkRefused $refused): self
    {
        if ($refused->refusal === JournalLinkRefused::TOO_MANY_LINKS) {
            return new self(JsonResponse::HTTP_SERVICE_UNAVAILABLE);
        }

        return new self(JsonResponse::HTTP_GONE, reason: new Some(Str::afterLast($refused->refusal, '.')));
    }

    /**
     * A question larger than this journal reads.
     */
    public static function tooLarge(): self
    {
        return new self(JsonResponse::HTTP_REQUEST_ENTITY_TOO_LARGE);
    }

    /**
     * A journal that shares no version with this one.
     */
    public static function noSharedVersion(): self
    {
        return new self(JsonResponse::HTTP_UPGRADE_REQUIRED, speaks: ContractVersion::SPOKEN);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function toResponse($request): JsonResponse
    {
        $body = [];

        foreach ($this->reason as $reason) {
            $body['reason'] = $reason;
        }

        if ($this->speaks !== []) {
            $body['speaks'] = $this->speaks;
        }

        return new JsonResponse((object) $body, $this->getStatusCode());
    }
}
