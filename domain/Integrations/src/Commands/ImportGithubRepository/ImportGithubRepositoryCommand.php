<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\ImportGithubRepository;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Support\Data\RecordIdentity;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\IntegrationCommand;
use Domain\Integrations\Policies\IntegrationPolicy;

/**
 * The owner adds a project from a repository of the connected GitHub account: a managed project folder is asked for
 * and the repository is cloned into it once the agent daemon holds it, after which it is prepared as any project.
 *
 * @extends IntegrationCommand<RecordIdentity>
 */
#[HandledBy(ImportGithubRepositoryHandler::class)]
#[Authorize(IntegrationPolicy::class, AccessType::Create)]
final readonly class ImportGithubRepositoryCommand extends IntegrationCommand
{
    public function __construct(public string $repositoryId, public string $fullName) {}

    /**
     * The provider whose account the command works with, read by the account's scope.
     */
    public function provider(): IntegrationProvider
    {
        return IntegrationProvider::Github;
    }
}
