<?php

declare(strict_types=1);

namespace App\Drivers\Routines;

use App\Accounts\Routines\AgentUserProbeRegistration;
use App\Accounts\Routines\SignInContainerRegistration;
use App\Bus\Routines\RoutineRegistry;
use App\Bus\Routines\ScalarType;
use App\Drivers\Routines\Actions\AdoptAgentContainer;
use App\Drivers\Routines\Actions\BindAgentContainer;
use App\Drivers\Routines\Actions\BuildAgentImage;
use App\Drivers\Routines\Actions\CheckMount;
use App\Drivers\Routines\Actions\ConfirmTurnStart;
use App\Drivers\Routines\Actions\CreateContainer;
use App\Drivers\Routines\Actions\HandleAdoptAgentContainer;
use App\Drivers\Routines\Actions\HandleBindAgentContainer;
use App\Drivers\Routines\Actions\HandleBuildAgentImage;
use App\Drivers\Routines\Actions\HandleCheckMount;
use App\Drivers\Routines\Actions\HandleConfirmTurnStart;
use App\Drivers\Routines\Actions\HandleCreateContainer;
use App\Drivers\Routines\Actions\HandleInspectAgentContainer;
use App\Drivers\Routines\Actions\HandleReconcileTurnStart;
use App\Drivers\Routines\Actions\HandleRemoveOwnedContainer;
use App\Drivers\Routines\Actions\HandleReserveAgentStart;
use App\Drivers\Routines\Actions\HandleStartClaimedContainer;
use App\Drivers\Routines\Actions\InspectAgentContainer;
use App\Drivers\Routines\Actions\ReconcileTurnStart;
use App\Drivers\Routines\Actions\RemoveOwnedContainer;
use App\Drivers\Routines\Actions\ReserveAgentStart;
use App\Drivers\Routines\Actions\StartClaimedContainer;
use App\Drivers\Routines\Data\AgentContainerObservation;
use App\Drivers\Routines\Data\AgentStartPlan;
use App\Drivers\Routines\Data\ContainerReference;
use App\Drivers\Routines\Data\TurnInput;
use App\Projects\Project\Routines\ProjectCloneRegistration;

final readonly class AgentContainerRegistration
{
    private const array ACTIONS = [
        [
            'reserve-agent-start',
            ReserveAgentStart::class,
            HandleReserveAgentStart::class,
            AgentStartPlan::class,
        ],
        [
            'inspect-agent-container',
            InspectAgentContainer::class,
            HandleInspectAgentContainer::class,
            AgentContainerObservation::class,
        ],
        [
            'adopt-agent-container',
            AdoptAgentContainer::class,
            HandleAdoptAgentContainer::class,
            ContainerReference::class,
        ],
        [
            'build-agent-image',
            BuildAgentImage::class,
            HandleBuildAgentImage::class,
            ScalarType::Void->value,
        ],
        [
            'create-container',
            CreateContainer::class,
            HandleCreateContainer::class,
            ContainerReference::class,
        ],
        [
            'check-mount',
            CheckMount::class,
            HandleCheckMount::class,
            ScalarType::Void->value,
        ],
        [
            'bind-agent-container',
            BindAgentContainer::class,
            HandleBindAgentContainer::class,
            ScalarType::Boolean->value,
        ],
        [
            'start-claimed-container',
            StartClaimedContainer::class,
            HandleStartClaimedContainer::class,
            ScalarType::Boolean->value,
        ],
        [
            'confirm-turn-start',
            ConfirmTurnStart::class,
            HandleConfirmTurnStart::class,
            ScalarType::Boolean->value,
        ],
        [
            'reconcile-turn-start',
            ReconcileTurnStart::class,
            HandleReconcileTurnStart::class,
            [
                ContainerReference::class,
                ScalarType::Void->value,
            ],
        ],
        [
            'remove-owned-container',
            RemoveOwnedContainer::class,
            HandleRemoveOwnedContainer::class,
            ScalarType::Void->value,
        ],
    ];

    public function __construct(
        private SessionWorkRegistration $work,
        private AgentUserProbeRegistration $probe,
        private SignInContainerRegistration $signIn,
        private ProjectCloneRegistration $projects,
    ) {}

    public function register(RoutineRegistry $registry): void
    {
        $version = AgentContainerRoutine::VERSION;

        $payloads = [
            TurnInput::class,
            AgentStartPlan::class,
            AgentContainerObservation::class,
            ContainerReference::class,
        ];

        $registry->dataCodecs($version, $payloads);

        $registry->dataActions($version, self::ACTIONS);

        $registry->routine(
            AgentContainerRoutine::NAME,
            $version,
            AgentContainerRoutine::class,
            TurnInput::class,
            ContainerReference::class,
        );

        $this->registerConsumers($registry);
    }

    private function registerConsumers(RoutineRegistry $registry): void
    {
        $this->work->register($registry);
        $this->probe->register($registry);
        $this->signIn->register($registry);
        $this->projects->register($registry);
    }
}
