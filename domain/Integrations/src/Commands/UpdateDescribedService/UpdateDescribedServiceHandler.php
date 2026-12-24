<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\UpdateDescribedService;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Data\DescribedServiceData;
use Domain\Integrations\Jobs\EraseAccountToken;
use Domain\Integrations\Models\DescribedService;
use Domain\Integrations\Support\SignInSeal;
use Generator;

#[Handles(UpdateDescribedServiceCommand::class)]
final readonly class UpdateDescribedServiceHandler extends CommandHandler
{
    public function __construct(private SignInSeal $signIns) {}

    /**
     * Seals the new sign-in, when there is one, gives the service what was reviewed, and erases the sign-in its account
     * no longer uses.
     *
     * @param  DescribedService  $service
     * @param  DescribedServiceData  $data
     * @param  Actor  $actor
     * @return Generator<mixed, EraseAccountToken, mixed, DescribedService>
     */
    public function handle(DescribedService $service, DescribedServiceData $data, Actor $actor): Generator
    {
        $sealed = $this->signIns->sealIntegration($data, $service->account->secretOwner());

        foreach ($service->describeAgain($actor, $sealed) as $unused) {
            yield new EraseAccountToken($unused);
        }

        return $service;
    }
}
