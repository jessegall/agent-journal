<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Concerns;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Secrets\Contracts\SecretStorage;
use Domain\Machines\Commands\OfferProcessLine\OfferProcessLineCommand;
use Domain\Machines\Models\MachineOffer;
use Tests\Support\FakeSecretStorage;

/**
 * Makes lines for Runs processes as a page does, in a journal with an https address and a sealed program.
 */
trait OffersProcessLines
{
    use SealsProgram;

    private FakeSecretStorage $secretStorage;

    /**
     * The line the current user gets, and the offer behind it.
     *
     * @param  Option<string>  $machineId
     * @return array{string, MachineOffer}
     */
    protected function offerProcessLine(Option $machineId = new None()): array
    {
        $this->fakeSecretStorage();

        $line = $this->dispatch(new OfferProcessLineCommand($machineId))->get();
        $offer = MachineOffer::query()->latest('id')->firstOrFail();

        return [$line, $offer];
    }

    /**
     * Gives the journal an https address and a program whose seal holds.
     */
    protected function openSecureJournal(): void
    {
        config(['app.url' => 'https://journal.example']);

        $this->sealProgram();
    }

    /**
     * Seals and opens the keys of the journal in memory, the same for the whole test.
     */
    protected function fakeSecretStorage(): void
    {
        $this->secretStorage ??= new FakeSecretStorage();

        $this->app->instance(SecretStorage::class, $this->secretStorage);
    }
}
