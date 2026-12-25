<?php

declare(strict_types=1);

namespace Domain\Integrations\Jobs;

use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Bus\Exceptions\DomainRefusal;
use Domain\Integrations\Commands\CreateRepositoryRequest\CreateRepositoryRequestCommand;
use Domain\Integrations\Commands\ForgetRepositoryRefusal\ForgetRepositoryRefusalCommand;
use Domain\Integrations\Commands\KeepRepositoryRefusal\KeepRepositoryRefusalCommand;
use Domain\Integrations\Data\RequestedRepositoryData;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Enums\RepositoryRights;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\RepositoryRequest;
use Domain\Integrations\Support\ChatAccess;
use Domain\Integrations\Support\ChatAccountReader;
use Domain\Integrations\Support\VersionControlFinder;
use Illuminate\Bus\Queueable;
use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Asks the users of the chats to allow a repository an agent was refused. Only what their account really reaches is asked
 * for, so no name an agent made up comes on their screen.
 */
#[Queue('long'), Connection('long')]
final class RequestRefusedRepository implements Job, ShouldQueue
{
    use Queueable;

    /**
     * How many repositories an agent has looked up in an hour; more are refused without a request to their user.
     */
    private const int HOURLY_LIMIT = 20;

    private const int HOUR = 3600;

    /**
     * It goes on the queue at once, as the work that was refused is undone with everything it kept.
     *
     * @param  string  $agentId
     * @param  list<string>  $inboxIds
     * @param  string  $repository  as a user reads it, with its server unless that is GitHub
     */
    public function __construct(
        public readonly string $agentId,
        public readonly array $inboxIds,
        public readonly string $repository,
    ) {
        $this->beforeCommit();
    }

    /**
     * Asks once in each chat that does not open it, for each account that is on there for chosen repositories alone.
     */
    public function handle(
        CommandBus $commands,
        CurrentActor $current,
        ChatAccountReader $chatAccounts,
        ChatAccess $access,
        VersionControlFinder $services,
        RateLimiter $limiter,
    ): void {
        foreach (RepositoryAddress::typed($this->repository) as $address) {
            foreach ($this->inboxIds as $inboxId) {
                foreach ($this->closedAccounts($chatAccounts, $inboxId, $address) as $account) {
                    if ($limiter->tooManyAttempts($this->limitKey(), self::HOURLY_LIMIT)) {
                        return;
                    }

                    // Kept before the service is requested, and for a repository that is not there too: otherwise the count of
                    // requests differs between the two.
                    $isFirst = $commands->dispatch(new KeepRepositoryRefusalCommand($account->id, $inboxId, $address));

                    if (! $isFirst) {
                        continue;
                    }

                    $limiter->hit($this->limitKey(), self::HOUR);

                    try {
                        $permit = $access->permitToLookUp($account->id);

                        $rights = $services->get($permit->provider)->rightsOf($permit, $address);
                    } catch (DomainRefusal) {
                        $commands->dispatch(new ForgetRepositoryRefusalCommand($account->id, $inboxId, $address));

                        continue;
                    }

                    if ($rights->isEmpty() || RepositoryRequest::wasMade($account, $inboxId, $address)) {
                        continue;
                    }

                    $isWriter = $rights->get()->is(RepositoryRights::Write);
                    $repository = RequestedRepositoryData::waiting($address, $isWriter);
                    $command = new CreateRepositoryRequestCommand($account->id, $inboxId, $repository);

                    $current->actingAs($this->agentId, static fn (): mixed => $commands->dispatch($command));
                }
            }
        }
    }

    /**
     * What the repositories of the agent are counted under.
     */
    private function limitKey(): string
    {
        return "integrations.refused-repositories.{$this->agentId}";
    }

    /**
     * The accounts on the server of the repository that are on in the chat for chosen ones and not for this one.
     *
     * @param  ChatAccountReader  $chatAccounts
     * @param  string  $inboxId
     * @param  RepositoryAddress  $address
     * @return list<IntegrationAccount>
     */
    private function closedAccounts(
        ChatAccountReader $chatAccounts,
        string $inboxId,
        RepositoryAddress $address,
    ): array {
        return IntegrationAccount::query()
            ->get()
            ->filter(static fn (IntegrationAccount $account): bool => $account->givesGitAccess()
                && $account->isOnServerOf($address)
                && $chatAccounts->accessIn($inboxId, $account)->is(ChatAccountAccess::Chosen)
                && ! $chatAccounts->opensIn([$inboxId], $account, $address))
            ->values()
            ->all();
    }
}
