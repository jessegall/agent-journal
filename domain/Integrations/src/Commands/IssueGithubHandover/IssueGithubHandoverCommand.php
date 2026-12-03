<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\IssueGithubHandover;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use Domain\Integrations\Policies\IntegrationPolicy;

/**
 * The owner asks for a one-line GitHub CLI handover: the journal keeps only the digest of its one-time code.
 *
 * @extends Command<string>
 */
#[Authorize(IntegrationPolicy::class, AccessType::Create)]
final readonly class IssueGithubHandoverCommand extends Command
{
    public function __construct(public string $codeDigest) {}
}
