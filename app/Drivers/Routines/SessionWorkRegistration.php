<?php

declare(strict_types=1);

namespace App\Drivers\Routines;

use App\Bus\Routines\Enums\ScalarType;
use App\Bus\Routines\RoutineRegistry;
use App\Drivers\Routines\Actions\Data\AdoptWorkContainer;
use App\Drivers\Routines\Actions\Data\FindWorkContainer;
use App\Drivers\Routines\Actions\Data\PlanWorkContainer;
use App\Drivers\Routines\Actions\Data\PublishWorkContainer;
use App\Drivers\Routines\Actions\Data\RemoveStoppedWorkContainer;
use App\Drivers\Routines\Actions\Data\RemoveWorkContainer;
use App\Drivers\Routines\Actions\Data\SessionEndCheck;
use App\Drivers\Routines\Actions\Data\StartContainer;
use App\Drivers\Routines\Actions\HandleAdoptWorkContainer;
use App\Drivers\Routines\Actions\HandleFindWorkContainer;
use App\Drivers\Routines\Actions\HandleIsSessionEnded;
use App\Drivers\Routines\Actions\HandlePlanWorkContainer;
use App\Drivers\Routines\Actions\HandlePublishWorkContainer;
use App\Drivers\Routines\Actions\HandleRemoveStoppedWorkContainer;
use App\Drivers\Routines\Actions\HandleRemoveWorkContainer;
use App\Drivers\Routines\Actions\HandleStartContainer;
use App\Drivers\Routines\Data\ContainerReference;
use App\Drivers\Routines\Data\SessionInput;
use App\Drivers\Routines\Data\StoredContainerStart;
use App\Drivers\Routines\Data\WorkHost;
use App\Drivers\Routines\Data\WorkHostNotice;
use App\Drivers\Routines\Data\WorkHostObservation;

final readonly class SessionWorkRegistration
{
    private const array ACTIONS = [
        [
            'find-work-container',
            FindWorkContainer::class,
            HandleFindWorkContainer::class,
            WorkHostObservation::class,
        ],
        [
            'adopt-work-container',
            AdoptWorkContainer::class,
            HandleAdoptWorkContainer::class,
            WorkHost::class,
        ],
        [
            'remove-stopped-work-container',
            RemoveStoppedWorkContainer::class,
            HandleRemoveStoppedWorkContainer::class,
            ScalarType::Void->value,
        ],
        [
            'plan-work-container',
            PlanWorkContainer::class,
            HandlePlanWorkContainer::class,
            StoredContainerStart::class,
        ],
        [
            'start-container',
            StartContainer::class,
            HandleStartContainer::class,
            ContainerReference::class,
        ],
        [
            'publish-work-container',
            PublishWorkContainer::class,
            HandlePublishWorkContainer::class,
            WorkHost::class,
        ],
        [
            'is-session-ended',
            SessionEndCheck::class,
            HandleIsSessionEnded::class,
            ScalarType::Boolean->value,
        ],
        [
            'remove-work-container',
            RemoveWorkContainer::class,
            HandleRemoveWorkContainer::class,
            ScalarType::Void->value,
        ],
    ];

    public function register(RoutineRegistry $registry): void
    {
        $type = SessionWorkContainerRoutine::type();
        $this->registerPayloads($registry, $type->version);
        $registry->dataActions($type->version, self::ACTIONS);

        $registry->routine(
            $type->name,
            $type->version,
            SessionWorkContainerRoutine::class,
            SessionInput::class,
            WorkHost::class,
        );

        $notice = SessionWorkContainerRoutine::noticeType();
        $registry->update($type, $notice, WorkHostNotice::class, ScalarType::Void->value);
    }

    private function registerPayloads(RoutineRegistry $registry, int $version): void
    {
        $payloads = [
            SessionInput::class,
            StoredContainerStart::class,
            WorkHost::class,
            WorkHostNotice::class,
            WorkHostObservation::class,
        ];

        $registry->dataCodecs($version, $payloads);
    }
}
