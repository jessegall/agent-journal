<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Dtos;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;
use App\Deprecated\Shell\Dtos\ProposedRule;

/**
 * One proposal read from a declaration file: the request id that makes a second import the same proposal, and the
 * rule with its evidence and examples.
 *
 * @deprecated
 */
final class DeclaredProposal extends Dto
{
    public function __construct(
        #[Ulid]
        public readonly string $requestId,
        public readonly ProposedRule $proposed,
    ) {}
}
