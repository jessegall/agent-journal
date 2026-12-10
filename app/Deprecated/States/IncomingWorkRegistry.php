<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Deprecated\States\Contracts\Work\IncomingWork;
use App\Deprecated\States\Contracts\Work\IncomingWorkRegistry as IncomingWorkRegistryContract;
use App\Deprecated\States\Exceptions\IncomingWorkFailed;
use App\Deprecated\States\Exceptions\IncomingWorkRepeated;
use Illuminate\Container\Container;
use Throwable;

/**
 * The incoming work registered at boot, in order, each built from the container on every hook and accepted before
 * the stack is restored.
 *
 * @deprecated
 */
final class IncomingWorkRegistry implements IncomingWorkRegistryContract
{
    /**
     * @var list<class-string<IncomingWork>>
     */
    private array $workClasses = [];

    public function register(string $class): void
    {
        if ($this->isRegisteredWork($class)) {
            throw IncomingWorkRepeated::forWork($class);
        }

        $this->workClasses[] = $class;
    }

    /**
     * @throws IncomingWorkFailed
     */
    public function acceptAll(): void
    {
        // The registry lives for the worker; each work is built in the request's own container, Octane's sandbox.
        $container = Container::getInstance();

        foreach ($this->workClasses as $workClass) {
            try {
                $container->make($workClass)->accept();
            } catch (Throwable $cause) {
                throw IncomingWorkFailed::forWork($workClass, $cause);
            }
        }
    }

    private function isRegisteredWork(string $class): bool
    {
        return in_array($class, $this->workClasses, true);
    }
}
