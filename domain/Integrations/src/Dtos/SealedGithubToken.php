<?php

declare(strict_types=1);

namespace Domain\Integrations\Dtos;

use Spatie\LaravelData\Dto;

/**
 * Who a GitHub token belongs to and where it lies sealed.
 */
final class SealedGithubToken extends Dto
{
    public function __construct(
        public readonly GithubIdentity $identity,
        public readonly string $reference,
    ) {}
}
