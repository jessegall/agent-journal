<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Actions;

use App\Docker\Contracts\DockerApi;
use App\Docker\Dtos\ContainerInspection;
use App\Sessions\SessionDriverLock;
use Closure;

final readonly class RemoveVerifiedContainer
{
    public function __construct(private DockerApi $docker, private SessionDriverLock $locks) {}

    /**
     * @param  Closure(): (ContainerInspection|null)  $inspect
     */
    public function remove(string $sessionId, Closure $inspect): bool
    {
        $found = $inspect();

        if ($found === null) {
            return true;
        }

        if ($found->isRunning()) {
            $this->docker->stopContainer($found->id);
        }

        return $this->removeAfterStop($found, $sessionId, $inspect);
    }

    /**
     * @param  Closure(): (ContainerInspection|null)  $inspect
     */
    private function removeAfterStop(ContainerInspection $found, string $sessionId, Closure $inspect): bool
    {
        $after = $inspect();

        if ($after === null) {
            return true;
        }

        if ($after->id !== $found->id || $after->isRunning()) {
            return false;
        }

        $this->locks->assertHeld($sessionId);
        $this->docker->removeStopped($after->id);

        return true;
    }
}
