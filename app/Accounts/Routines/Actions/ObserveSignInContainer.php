<?php

declare(strict_types=1);

namespace App\Accounts\Routines\Actions;

use App\Accounts\Models\SignInAttempt;
use App\Accounts\Routines\Data\SignInInput;
use App\Accounts\Routines\SignInContainerPreparation;
use App\Accounts\Routines\SignInObservation;
use App\Docker\Contracts\DockerApi;
use App\Docker\Dtos\ContainerInspection;

final readonly class ObserveSignInContainer
{
    public function __construct(
        private DockerApi $docker,
        private SignInContainerPreparation $preparation,
        private HandleFindSignInContainer $finder,
    ) {}

    public function inspect(SignInAttempt $attempt, string $containerId): SignInObservation|null
    {
        $input = SignInInput::from(['attemptId' => $attempt->id]);
        $found = $this->finder->inspect($containerId, $input);

        if ($found === null) {
            return null;
        }

        return $this->observation($attempt, $found);
    }

    private function observation(SignInAttempt $attempt, ContainerInspection $found): SignInObservation
    {
        $containerId = $found->id;
        $output = $this->docker->containerLogs($containerId);
        $protocol = $this->preparation->protocol($attempt);
        $challenge = $protocol->challengeFrom($output);
        $exitCode = $found->state->hasExited() ? $found->state->exitCode : null;
        $digest = hash('sha256', serialize([$containerId, $challenge?->address, $challenge?->code, $exitCode]));

        return new SignInObservation($containerId, $digest, $challenge, $exitCode);
    }
}
