<?php

declare(strict_types=1);

namespace Domain\Integrations\Dtos;

use App\Deprecated\Data\Attributes\Rules\ExternalId;
use Spatie\LaravelData\Dto;

/**
 * Who a GitHub token belongs to, as GitHub answers it: the account's numeric id and its login.
 *
 * @deprecated
 */
final class GithubIdentity extends Dto
{
    public function __construct(
        #[ExternalId('GitHub')]
        public readonly string $remoteId,
        public readonly string $login,
    ) {}
}
