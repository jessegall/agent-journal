<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\IssueGithubHandover;

use App\Deprecated\Support\Data\RecordIdentity;
use Domain\Integrations\IntegrationCommand;

/**
 * The owner asks for a one-line GitHub CLI handover: the journal keeps only the digest of its one-time code.
 *
 * @extends IntegrationCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class IssueGithubHandoverCommand extends IntegrationCommand
{
    public function __construct(public string $codeDigest) {}
}
