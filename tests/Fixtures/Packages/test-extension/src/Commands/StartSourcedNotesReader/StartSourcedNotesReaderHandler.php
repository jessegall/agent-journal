<?php

declare(strict_types=1);

namespace Domain\TestExtension\Commands\StartSourcedNotesReader;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Some;
use Domain\Delegation\Contracts\DelegationApi;
use Domain\Delegation\DelegationDomain;
use Domain\Delegation\Enums\DispatchPlace;
use Domain\Integrations\Contracts\IntegrationsApi;
use Domain\Integrations\Contracts\ServiceContract;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\IntegrationsDomain;
use Domain\Integrations\ServiceFilters;
use Domain\TestExtension\Data\StartNotesReaderData;

#[Handles(StartSourcedNotesReaderCommand::class)]
#[RequiresOptionalDomain(DelegationDomain::class)]
#[RequiresOptionalDomain(IntegrationsDomain::class)]
final readonly class StartSourcedNotesReaderHandler extends CommandHandler
{
    public function __construct(
        private DelegationApi $delegation,
        private IntegrationsApi $integrations,
        private ActorUserReader $users,
    ) {}

    /**
     * Starts the child agent in Docker and, before its first turn, leaves it only the services that change nothing.
     */
    public function handle(Actor $actor, StartNotesReaderData $data): void
    {
        $work = __('test_extension.reader.work', [
            'notes' => '',
            'question' => $data->question,
        ]);

        // In Docker, as a list does not hold on a machine of the user.
        $reader = $this->delegation->dispatchAgent(
            $data->profile,
            __('test_extension.reader.role'),
            $work,
            startsIn: new Some(DispatchPlace::Docker),
        );

        $this->integrations->limitAgent($reader->agentId, new Some($this->readingServices($actor)));
    }

    /**
     * The services of the user that only read, each usable at once, by their id.
     *
     * @param  Actor  $actor
     * @return array<string, ChatAccountAccess>
     */
    private function readingServices(Actor $actor): array
    {
        $userId = $this->users->userIdOf($actor->actorId());

        return $this->integrations->findServices(ServiceFilters::connectedBy($userId))
            ->filter(static fn (ServiceContract $service): bool => $service->isReadOnly)
            ->map(static fn (): ChatAccountAccess => ChatAccountAccess::AtOnce)
            ->all();
    }
}
