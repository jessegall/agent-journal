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
    public function removeTemporary(Closure $inspect): bool
    {
        return $this->removeWithLockCheck($inspect, static function (): void {});
    }

    /**
     * @param  Closure(): (ContainerInspection|null)  $inspect
     */
    public function remove(string $sessionId, Closure $inspect): bool
    {
        return $this->removeWithLockCheck($inspect, fn () => $this->locks->assertHeld($sessionId));
    }

    /**
     * @param  Closure(): (ContainerInspection|null)  $inspect
     * @param  Closure(): void  $assertLock
     */
    private function removeWithLockCheck(Closure $inspect, Closure $assertLock): bool
    {
        $found = $inspect();

        if ($found === null) {
            return true;
        }

        if ($found->isRunning()) {
            $this->docker->stopContainer($found->id);
        }

        return $this->removeAfterStop($found, $inspect, $assertLock);
    }

    /**
     * @param  Closure(): (ContainerInspection|null)  $inspect
     * @param  Closure(): void  $assertLock
     */
    private function removeAfterStop(ContainerInspection $found, Closure $inspect, Closure $assertLock): bool
    {
        $after = $inspect();

        if ($after === null) {
            return true;
        }

        if ($this->hasChangedAfterStop($after, $found)) {
            return false;
        }

        $assertLock();
        $this->docker->removeStopped($after->id);

        return true;
    }

    private function hasChangedAfterStop(
        \App\Docker\Dtos\ContainerInspection $after,
        \App\Docker\Dtos\ContainerInspection $found,
    ): bool
    {
        return $after->id !== $found->id || $after->isRunning();
    }
}
