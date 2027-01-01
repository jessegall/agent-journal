<?php

declare(strict_types=1);

namespace Domain\Artifacts\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Artifacts\Enums\LinkLifetime;
use SensitiveParameter;

/**
 * What a person approved when they asked for a link.
 */
final class LinkIssue extends JournalDto
{
    /**
     * @param  string  $releaseId  the frozen copy that was reviewed
     * @param  string  $manifestHash  what was reviewed of it
     * @param  string  $secretDigest  the SHA-256 of the secret the browser made
     * @param  LinkLifetime  $lifetime
     * @param  int  $generation  the generation the page showed; 0 while the artifact never had a link
     * @param  string  $operationId  names this press, so a lost answer is given again
     * @param  Option<string>  $passwordDigest  what the viewer compares a password with; none for a link without one
     * @param  Option<string>  $secret  the secret itself, sealed so the link can be shown again
     */
    public function __construct(
        public readonly string $releaseId,
        public readonly string $manifestHash,
        public readonly string $secretDigest,
        public readonly LinkLifetime $lifetime,
        public readonly int $generation,
        public readonly string $operationId,
        public readonly Option $passwordDigest = new None(),
        #[SensitiveParameter]
        public readonly Option $secret = new None(),
        public readonly bool $plays = false,
    ) {}
}
