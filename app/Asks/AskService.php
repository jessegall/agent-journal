<?php

declare(strict_types=1);

namespace App\Asks;

use App\Asks\Contracts\AskType;
use App\Asks\Enums\AskOriginType;
use App\Bus\AdvisoryLock;
use App\Models\Asks\Ask;
use App\Support\ActorReference;
use App\Support\RecordIdentity;
use App\Values\ProfileKey;

/**
 * Opens an ask on the requester's route for its type, under the supervisor graph lock; the same submission key
 * finds the ask it opened before. Routing it is the caller's next step.
 */
final readonly class AskService
{
    public function __construct(
        private SupervisorDefinitions $routes,
        private AdvisoryLock $lock,
    ) {}

    public function open(
        ActorReference $requester,
        AskType $type,
        string $submissionKey,
        string $body,
        RecordIdentity|null $work,
        AskOriginType $origin,
    ): Ask {
        $reference = Ask::resolveNewReference();
        $subject = $type->resolver()->resolve($type->subject(), $reference, $work);

        $route = $this->lock->lock(
            SupervisorDefinitions::GRAPH_LOCK,
            fn () => $this->routes->routeFor($requester, $type->key()),
        );

        return Ask::create(
            $reference,
            $requester,
            $type->key(),
            $submissionKey,
            $body,
            $subject,
            $route->target,
            $origin,
        );
    }

    /**
     * Opens an ask on the route of a profile, such as the role a review was first sent to, whoever asks now; the ask
     * keeps following that profile's route.
     */
    public function openOnProfile(
        ProfileKey $routeProfile,
        ActorReference $requester,
        AskType $type,
        string $submissionKey,
        string $body,
        RecordIdentity|null $work,
        AskOriginType $origin,
    ): Ask {
        $reference = Ask::resolveNewReference();
        $subject = $type->resolver()->resolve($type->subject(), $reference, $work);

        $route = $this->lock->lock(
            SupervisorDefinitions::GRAPH_LOCK,
            fn () => $this->routes->routeForProfile($routeProfile, $type->key()),
        );

        return Ask::create(
            $reference,
            $requester,
            $type->key(),
            $submissionKey,
            $body,
            $subject,
            $route->target,
            $origin,
            $routeProfile,
        );
    }
}
