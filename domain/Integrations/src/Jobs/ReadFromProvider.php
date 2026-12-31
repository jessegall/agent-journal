<?php

declare(strict_types=1);

namespace Domain\Integrations\Jobs;

use App\Engine\Actors\ActorResolver;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Git\RepositoryAddress;
use Domain\Integrations\Commands\NoteProviderRead\NoteProviderReadCommand;
use Domain\Integrations\Contracts\RepositoryListReader;
use Domain\Integrations\Data\ListedRepositoryData;
use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\Enums\ProviderRead;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ProviderReadCache;
use Domain\Integrations\Support\UserAccess;
use Domain\Integrations\Support\VersionControlFinder;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Reads at the service of an account what a screen of its user shows, on the worker for long jobs.
 */
final class ReadFromProvider implements Job, ShouldQueue
{
    public int $tries = 1;

    public string $connection = 'long';

    public function __construct(
        public readonly string $accountId,
        public readonly string $actorId,
        public readonly ProviderRead $read,
        public readonly string $subject,
    ) {}

    /**
     * Keeps what the service gave or why it did not, for a user who may still use the account; nothing for one who may
     * not.
     */
    public function handle(
        ActorResolver $actors,
        UserAccess $access,
        ProviderReadCache $reads,
        VersionControlFinder $services,
        CommandBus $commands,
    ): void {
        foreach (IntegrationAccount::findById($this->accountId) as $account) {
            $permit = $access->permitFor($actors->actorOf($this->actorId), $account);

            try {
                $value = $this->valueFrom($permit, $services);

                $reads->keep($this->read, $permit, $this->subject, $value);
            } catch (DomainRefusal $refusal) {
                $reads->fail($this->read, $permit, $this->subject, $refusal->getMessage());
            } finally {
                $reads->forget($this->read, $permit, $this->subject);
            }

            $commands->dispatch(new NoteProviderReadCommand($account->id));
        }
    }

    /**
     * What the service gives, as plain values.
     */
    private function valueFrom(KeyPermit $permit, VersionControlFinder $services): mixed
    {
        return match ($this->read) {
            ProviderRead::Listing => array_map(
                static fn (ListedRepositoryData $repository): array => $repository->toArray(),
                self::listingOf($permit, $services),
            ),
            ProviderRead::Rights => RepositoryAddress::typed($this->subject)
                ->flatMap($services->get($permit->provider)->rightsOf($permit, ?))
                ->isDefined(),
        };
    }

    /**
     * The repositories the service lists for the account; none for a service without a list.
     *
     * @param  KeyPermit  $permit
     * @param  VersionControlFinder  $services
     * @return list<ListedRepositoryData>
     */
    private static function listingOf(KeyPermit $permit, VersionControlFinder $services): array
    {
        $service = $services->get($permit->provider);

        if ($service instanceof RepositoryListReader) {
            return $service->repositoriesOf($permit);
        }

        return [];
    }
}
