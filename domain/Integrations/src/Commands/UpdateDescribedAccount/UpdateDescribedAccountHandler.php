<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\UpdateDescribedAccount;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Data\DescribedServiceData;
use Domain\Integrations\Jobs\EraseAccountToken;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\SignInSeal;
use Generator;

#[Handles(UpdateDescribedAccountCommand::class)]
final readonly class UpdateDescribedAccountHandler extends CommandHandler
{
    public function __construct(private SignInSeal $signIns) {}

    /**
     * Seals the new sign-in, when there is one, gives the account what was reviewed, and erases the sign-in it no longer
     * uses.
     *
     * @param  IntegrationAccount  $account
     * @param  DescribedServiceData  $data
     * @param  Actor  $actor
     * @return Generator<mixed, EraseAccountToken, mixed, IntegrationAccount>
     */
    public function handle(IntegrationAccount $account, DescribedServiceData $data, Actor $actor): Generator
    {
        $sealed = $this->signIns->sealIntegration($data, $account->secretOwner());

        foreach ($account->describeAgain($actor, $sealed) as $unused) {
            yield new EraseAccountToken($unused);
        }

        return $account;
    }
}
