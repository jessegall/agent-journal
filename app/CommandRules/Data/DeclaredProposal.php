<?php

declare(strict_types=1);

namespace App\CommandRules\Data;

use Spatie\LaravelData\Dto;

/**
 * One proposal read from a declaration file: the request id that makes a second import the same proposal, and the
 * rule with its evidence and examples.
 */
final class DeclaredProposal extends Dto
{
    public function __construct(public readonly string $requestId, public readonly ProposedRule $proposed) {}
}
