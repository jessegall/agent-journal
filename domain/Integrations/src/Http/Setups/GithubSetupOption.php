<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Setups;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\CurrentActor;
use App\Enums\Icon;
use App\Http\Data\CreationOptionData;
use App\Http\Data\ProjectChoiceData;
use App\Http\Support\RoutedSetupOption;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Enums\IntegrationAccountStatus;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Models\IntegrationAccount;
use Override;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Connecting a project by cloning its GitHub repository.
 */
final readonly class GithubSetupOption extends RoutedSetupOption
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
    public function newChatChoice(): Option
    {
        $option = CreationOptionData::from([
            'value' => 'connect-github',
            'label' => __('integrations.setups.github_option.new_chat_label'),
            'note' => __('integrations.setups.github_option.option.line'),
            'href' => route($this->dialogRoute()),
            'icon' => Icon::Github,
        ]);

        return Some::create(ProjectChoiceData::withWorkspaces($option, true, true));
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
        return IntegrationAccount::query()->ofActor($actor->getKey())->ofProvider(IntegrationManifestData::GITHUB)
            ->withStatus(IntegrationAccountStatus::Connected)->exists();
    }
}
