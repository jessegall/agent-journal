<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\TryServiceAgain;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Exceptions\ActionRefused;
use Domain\Integrations\Jobs\CallServiceAgain;
use Domain\Integrations\Models\DescribedService;
use Generator;

#[Handles(TryServiceAgainCommand::class)]
final readonly class TryServiceAgainHandler extends CommandHandler
{
    /**
     * Has the call made once the command is over, as a request to another service never leaves inside a transaction.
     *
     * @param  DescribedService  $service
     * @param  Actor  $actor
     * @return Generator<int, CallServiceAgain, mixed, void>
     *
     * @throws ActionRefused
     */
    public function handle(DescribedService $service, Actor $actor): Generator
    {
        $service->offerToRead($actor)->getOrThrow(ActionRefused::unavailable());

        yield new CallServiceAgain($service->id, $actor->actorId());
    }
}
