<?php

declare(strict_types=1);

namespace App\Accounts\Routines;

use App\Accounts\Routines\Actions\Data\AdoptSignInContainer;
use App\Accounts\Routines\Actions\Data\BindSignInContainer;
use App\Accounts\Routines\Actions\Data\BuildSignInImage;
use App\Accounts\Routines\Actions\Data\CleanSignInAttempt;
use App\Accounts\Routines\Actions\Data\FindSignInContainer;
use App\Accounts\Routines\Actions\Data\PrepareSignInAttempt;
use App\Accounts\Routines\Actions\Data\RecordSignInObservation;
use App\Accounts\Routines\Actions\Data\StartSignInContainer;
use App\Accounts\Routines\Actions\HandleAdoptSignInContainer;
use App\Accounts\Routines\Actions\HandleBindSignInContainer;
use App\Accounts\Routines\Actions\HandleBuildSignInImage;
use App\Accounts\Routines\Actions\HandleCleanSignInAttempt;
use App\Accounts\Routines\Actions\HandleFindSignInContainer;
use App\Accounts\Routines\Actions\HandlePrepareSignInAttempt;
use App\Accounts\Routines\Actions\HandleRecordSignInObservation;
use App\Accounts\Routines\Actions\HandleStartSignInContainer;
use App\Accounts\Routines\Data\SignInHost;
use App\Accounts\Routines\Data\SignInInput;
use App\Accounts\Routines\Data\SignInNotice;
use App\Accounts\Routines\Data\SignInPlan;
use App\Accounts\Routines\Data\SignInProgress;
use App\Bus\Routines\Enums\ScalarType;
use App\Bus\Routines\RoutineRegistry;
use App\Drivers\Routines\Data\ContainerReference;

final readonly class SignInContainerRegistration
{
    private const array ACTIONS = [
        [
            'prepare-sign-in-attempt',
            PrepareSignInAttempt::class,
            HandlePrepareSignInAttempt::class,
            SignInPlan::class,
        ],
        [
            'find-sign-in-container',
            FindSignInContainer::class,
            HandleFindSignInContainer::class,
            SignInHost::class,
        ],
        [
            'adopt-sign-in-container',
            AdoptSignInContainer::class,
            HandleAdoptSignInContainer::class,
            ContainerReference::class,
        ],
        [
            'build-sign-in-image',
            BuildSignInImage::class,
            HandleBuildSignInImage::class,
            ScalarType::Void->value,
        ],
        [
            'start-sign-in-container',
            StartSignInContainer::class,
            HandleStartSignInContainer::class,
            ScalarType::Void->value,
        ],
        [
            'bind-sign-in-container',
            BindSignInContainer::class,
            HandleBindSignInContainer::class,
            ScalarType::Void->value,
        ],
        [
            'record-sign-in-observation',
            RecordSignInObservation::class,
            HandleRecordSignInObservation::class,
            SignInProgress::class,
        ],
        [
            'clean-sign-in-attempt',
            CleanSignInAttempt::class,
            HandleCleanSignInAttempt::class,
            ScalarType::Void->value,
        ],
    ];

    public function register(RoutineRegistry $registry): void
    {
        $type = SignInContainerRoutine::type();

        $payloads = [
            SignInInput::class,
            SignInPlan::class,
            SignInHost::class,
            SignInProgress::class,
            SignInNotice::class,
        ];

        $registry->dataCodecs($type->version, $payloads);
        $registry->dataActions($type->version, self::ACTIONS);

        $registry->routine(
            $type->name,
            $type->version,
            SignInContainerRoutine::class,
            SignInInput::class,
            SignInProgress::class,
        );

        $registry->update($type, SignInContainerRoutine::noticeType(), SignInNotice::class, ScalarType::Void->value);
    }
}
