<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\IssueGithubHandover;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Support\Data\RecordIdentity;
use Domain\Integrations\IntegrationCommand;
use Domain\Integrations\Policies\IntegrationPolicy;

/**
 * The owner asks for a one-line GitHub CLI handover: the journal keeps only the digest of its one-time code.
 *
 * @extends IntegrationCommand<RecordIdentity>
 */
#[HandledBy(IssueGithubHandoverHandler::class)]
#[Authorize(IntegrationPolicy::class, AccessType::Create)]
final readonly class IssueGithubHandoverCommand extends IntegrationCommand
{
    public function __construct(public string $codeDigest) {}
}
