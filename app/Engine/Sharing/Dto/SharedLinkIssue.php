<?php

declare(strict_types=1);

namespace App\Engine\Sharing\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sharing\Enums\ShareLifetime;
use SensitiveParameter;

/**
 * What a person approved when they asked for the public link of a record.
 */
final class SharedLinkIssue extends JournalDto
{
    /**
     * @param  string  $copyId  the reviewed page
     * @param  string  $manifestHash  what was reviewed of it
     * @param  string  $keyDigest  the SHA-256 of the key the browser made
     * @param  string  $key  the key itself, sealed so the link can be shown again
     * @param  ShareLifetime  $lifetime
     * @param  int  $generation  the generation the page showed; 0 while the record never had a link
     * @param  string  $operationId  names this press, so a lost answer is given again
     * @param  Option<string>  $passwordDigest  what the viewer compares a password with; none for a link without one
     */
    public function __construct(
        public readonly string $copyId,
        public readonly string $manifestHash,
        public readonly string $keyDigest,
        #[SensitiveParameter]
        public readonly string $key,
        public readonly ShareLifetime $lifetime,
        public readonly int $generation,
        public readonly string $operationId,
        public readonly Option $passwordDigest = new None(),
    ) {}

    /**
     * What differs between this press and another with the same operation id, its presser among it. The key is left out,
     * as its digest stands for it.
     *
     * @param  string  $actorId
     * @return string
     */
    public function inputs(string $actorId): string
    {
        return hash('sha256', json_encode([
            $actorId,
            $this->copyId,
            $this->manifestHash,
            $this->keyDigest,
            $this->lifetime->value,
            $this->generation,
            $this->passwordDigest->getOrElse(null),
        ], JSON_THROW_ON_ERROR));
    }
}
