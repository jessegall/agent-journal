<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Exceptions\DomainRefusal;
use Domain\Integrations\Data\AccountRepositoryData;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Projects\Contracts\RepositoryListSource;
use Domain\Projects\Data\RepositoryChoiceData;
use Domain\Projects\Data\RepositoryChoicesData;
use Override;

/**
 * Lists the repositories a user reads at the Git servers they connected, for a new project. GitHub has steps of its own
 * for that.
 */
final readonly class ServerRepositoryList implements RepositoryListSource
{
    public function __construct(
        private AccountRepositoryReader $repositories,
        private UserAccess $access,
        private ProviderReadCache $reads,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function repositoriesFor(Actor $user): RepositoryChoicesData
    {
        $accounts = $this->accountsOf($user);
        $found = RepositoryChoicesData::from();

        foreach ($accounts as $account) {
            $found = $found->joinedWith($this->repositoriesOf($user, $account));
        }

        return $found;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function eventsFor(Actor $user): array
    {
        return $this->reads->eventsOf($this->accountsOf($user));
    }

    /**
     * The accounts of the user on Git servers, the newest first.
     *
     * @param  Actor  $user
     * @return list<IntegrationAccount>
     */
    private function accountsOf(Actor $user): array
    {
        return IntegrationAccount::query()->onGitServers()->forActor($user->actorId())->newestNumberFirst()->get()
            ->values()
            ->all();
    }

    /**
     * What the one account reads, or why it could not be listed.
     */
    private function repositoriesOf(Actor $user, IntegrationAccount $account): RepositoryChoicesData
    {
        try {
            $permit = $this->access->permitFor($user, $account);
            $listed = $this->repositories->repositoriesOf($permit);
        } catch (DomainRefusal $refusal) {
            return RepositoryChoicesData::failed($refusal->getMessage());
        }

        foreach ($listed as $repositories) {
            return RepositoryChoicesData::from(['choices' => array_map(self::choiceOf(...), $repositories)]);
        }

        return RepositoryChoicesData::pending(__('integrations.provider_read.pending'));
    }

    /**
     * The repository as a choice, by its address on the web.
     */
    private static function choiceOf(AccountRepositoryData $repository): RepositoryChoiceData
    {
        $address = "https://{$repository->fullName}.git";

        return RepositoryChoiceData::from([
            'value' => $address,
            'label' => $repository->fullName,
            'note' => $repository->line,
        ]);
    }
}
