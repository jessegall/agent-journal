<?php

declare(strict_types=1);

namespace App\Accounts\Routines;

use App\Accounts\Routines\Actions\Data\CleanProbeFolder;
use App\Accounts\Routines\Actions\Data\PrepareProbeFolder;
use App\Accounts\Routines\Actions\Data\ReadProbeOwner;
use App\Accounts\Routines\Actions\Data\SaveAgentUser;
use App\Accounts\Routines\Actions\Data\StartProbeContainer;
use App\Accounts\Routines\Actions\HandleCleanProbeFolder;
use App\Accounts\Routines\Actions\HandlePrepareProbeFolder;
use App\Accounts\Routines\Actions\HandleReadProbeOwner;
use App\Accounts\Routines\Actions\HandleSaveAgentUser;
use App\Accounts\Routines\Actions\HandleStartProbeContainer;
use App\Accounts\Routines\Data\ProbeInput;
use App\Accounts\Routines\Data\ProbeNotice;
use App\Accounts\Routines\Data\ProbePlan;
use App\Accounts\Routines\Data\RunningProbe;
use App\Accounts\Routines\Pipes\FinishProbe;
use App\Accounts\Routines\Pipes\PrepareProbe;
use App\Accounts\Routines\Pipes\StartProbe;
use App\Accounts\Routines\Pipes\WaitForProbe;
use App\Bus\Routines\Enums\ScalarType;
use App\Bus\Routines\RoutineRegistry;
use App\Drivers\Routines\Actions\Data\CleanTemporaryContainer;
use App\Drivers\Routines\Actions\HandleCleanTemporaryContainer;
use App\Projects\Project\Routines\Actions\Data\BuildProjectImage;
use App\Projects\Project\Routines\Actions\HandleBuildProjectImage;

final readonly class AgentUserProbeRegistration
{
    private const array ACTIONS = [
        [
            'prepare-probe-folder',
            PrepareProbeFolder::class,
            HandlePrepareProbeFolder::class,
            ProbePlan::class,
        ],
        [
            'build-project-image',
            BuildProjectImage::class,
            HandleBuildProjectImage::class,
            ScalarType::Void->value,
        ],
        [
            'start-probe-container',
            StartProbeContainer::class,
            HandleStartProbeContainer::class,
            RunningProbe::class,
        ],
        [
            'read-probe-owner',
            ReadProbeOwner::class,
            HandleReadProbeOwner::class,
            ScalarType::Integer->value,
        ],
        [
            'clean-probe-folder',
            CleanProbeFolder::class,
            HandleCleanProbeFolder::class,
            ScalarType::Void->value,
        ],
        [
            'save-agent-user',
            SaveAgentUser::class,
            HandleSaveAgentUser::class,
            ScalarType::Integer->value,
        ],
        [
            'clean-temporary-container',
            CleanTemporaryContainer::class,
            HandleCleanTemporaryContainer::class,
            ScalarType::Void->value,
        ],
    ];

    private const array PIPES = [
        [
            PrepareProbe::class,
            ProbeInput::class,
            ProbePlan::class,
        ],
        [
            StartProbe::class,
            ProbePlan::class,
            RunningProbe::class,
        ],
        [
            WaitForProbe::class,
            RunningProbe::class,
            RunningProbe::class,
        ],
        [
            FinishProbe::class,
            RunningProbe::class,
            ScalarType::Integer->value,
        ],
    ];

    public function register(RoutineRegistry $registry): void
    {
        $type = AgentUserProbeRoutine::type();
        $this->registerPayloads($registry, $type->version);
        $registry->dataActions($type->version, self::ACTIONS);
        $this->registerPipes($registry);

        $registry->routine(
            $type->name,
            $type->version,
            AgentUserProbeRoutine::class,
            ProbeInput::class,
            ScalarType::Integer->value,
        );

        $update = AgentUserProbeRoutine::noticeType();
        $registry->update($type, $update, ProbeNotice::class, ScalarType::Void->value);
    }

    private function registerPayloads(RoutineRegistry $registry, int $version): void
    {
        $payloads = [
            ProbeInput::class,
            ProbePlan::class,
            RunningProbe::class,
            ProbeNotice::class,
        ];

        $registry->dataCodecs($version, $payloads);
    }

    private function registerPipes(RoutineRegistry $registry): void
    {
        foreach (self::PIPES as [$pipe, $input, $output]) {
            $registry->leaf($pipe, $input, $output);
        }
    }
}
