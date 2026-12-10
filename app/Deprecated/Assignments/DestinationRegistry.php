<?php

declare(strict_types=1);

namespace App\Deprecated\Assignments;

use App\Deprecated\Assignments\Exceptions\AssignmentTypeUnavailable;
use App\Deprecated\Records\Contracts\AssignmentDestination as AssignmentDestinationContract;
use App\Deprecated\Records\Contracts\DestinationProvider;
use App\Deprecated\Support\Assign\AssigneeIdentity;
use App\Deprecated\Support\Registry;
use Illuminate\Container\Container;

/**
 * The destination provider of each assignee type, registered at boot, and the destinations of a requested recipient
 * through the provider of its type.
 *
 * @deprecated
 */
final class DestinationRegistry
{
    /**
     * @var Registry<class-string<DestinationProvider>>
     */
    private readonly Registry $providers;

    public function __construct()
    {
        $this->providers = Registry::replacing(AssignmentTypeUnavailable::forType(...));
    }

    /**
     * @param  class-string<DestinationProvider>  $providerClass
     */
    public function register(string $assigneeType, string $providerClass): void
    {
        $this->providers->put($assigneeType, $providerClass);
    }

    /**
     * @throws AssignmentTypeUnavailable
     */
    public function destinationsFor(AssigneeIdentity $requested): AssignmentDestinationContract
    {
        return Container::getInstance()->make($this->providers->get($requested->type))->destinationsFor($requested);
    }
}
