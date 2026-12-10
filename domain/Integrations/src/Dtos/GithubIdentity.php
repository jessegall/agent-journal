<?php

declare(strict_types=1);

namespace Domain\Integrations\Dtos;

use App\Engine\Records\Attributes\ExternalId;
use Spatie\LaravelData\Dto;

/**
 * Who GitHub says a token belongs to.
 */
final class GithubIdentity extends Dto
{
    public function __construct(
        #[ExternalId('GitHub')]
        public readonly string $remoteId,
        public readonly string $login,
    ) {}
}
