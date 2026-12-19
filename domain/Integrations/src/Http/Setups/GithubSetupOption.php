<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Setups;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Enums\IntegrationAccountStatus;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Projects\Contracts\SetupOption;
use Override;

/**
 * Connecting a project by cloning its GitHub repository.
 */
final readonly class GithubSetupOption extends SetupOption
{
    public function __construct(
        private CurrentActor $current,
        private IntegrationRegistry $services,
    ) {
        parent::__construct(Icon::Github);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isOffered(): bool
    {
        return $this->services->offersGithubProjects();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function projectListLabel(): Option
    {
        return new Some(__('integrations.setups.github_option.new_chat_label'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function choice(): string
    {
        return 'github';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setupRoute(): string
    {
        return 'setup.connect.github';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function dialogRoute(): string
    {
        if ($this->hasConnectedAccount()) {
            return 'projects.add.github.accounts';
        }

        return 'projects.add.github';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return __('integrations.setups.github_option.option.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function line(): string
    {
        return __('integrations.setups.github_option.option.line');
    }

    /**
     * Whether the viewer has a GitHub account connected, so adding a project opens on choosing it.
     */
    private function hasConnectedAccount(): bool
    {
        return $this->current->acting()->filter(self::ownsConnectedAccount(...))->isDefined();
    }

    /**
     * Whether the actor has a connected GitHub account.
     */
    private static function ownsConnectedAccount(Actor $actor): bool
    {
        return IntegrationAccount::query()->forActor($actor->actorId())->forProvider(IntegrationManifestData::GITHUB)
            ->withStatus(IntegrationAccountStatus::Connected)->exists();
    }
}
