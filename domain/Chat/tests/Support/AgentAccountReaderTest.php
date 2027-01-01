<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use App\Drivers\Claude;
use App\Engine\Drivers\Accounts\Commands\CreateLocalAccount\CreateLocalAccountCommand;
use App\Engine\Drivers\Accounts\Contracts\AccountContract;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Data\CreateLocalAccountData;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\Driver;
use Domain\Chat\Data\AgentAccountChoiceData;
use Domain\Chat\Support\AgentAccountReader;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AgentAccountReader::class)]
final class AgentAccountReaderTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_every_driver_lists_only_accounts_it_can_go_on_with(): void
    {
        $providers = $this->domain(AccountProviderRegistry::class);
        $heldIds = [];

        foreach ($providers->all() as $provider) {
            $heldIds[] = $this->heldAccount($provider, "Work {$provider->label()}");
        }

        foreach ($providers->drivers() as $driver) {
            if ($driver::settingsNote()->isDefined()) {
                continue;
            }

            $provider = $providers->ofDriver($driver);
            $agent = $this->agentOf($driver, $this->ownAccountOf($driver));

            foreach ($this->reader()->listedFor($agent) as $account) {
                $this->assertTrue($driver::driverOn($account)->isDefined(), "{$driver} and {$account->label}");
            }

            foreach ($this->choicesOf($agent) as $choice) {
                $this->assertSame($choice->driver !== $provider->key(), $choice->note->isDefined(), $driver);
            }

            $this->assertGreaterThan(1, $this->reader()->listedFor($agent)->count(), $driver);
        }
    }

    public function test_an_account_that_stays_where_it_was_made_is_not_listed_for_an_agent_on_a_machine(): void
    {
        $providers = $this->domain(AccountProviderRegistry::class);
        $bound = array_filter(
            $providers->all(),
            static fn (AccountProvider $provider): bool => ! $provider->signIn()->worksOnOtherMachines(),
        );

        $this->assertNotEmpty($bound);

        foreach ($bound as $provider) {
            $heldId = $this->heldAccount($provider, "Work {$provider->label()}");

            foreach ([$provider->terminalDriver(), $provider->relayDriver()] as $driver) {
                $localId = $this->ownAccountOf($driver);
                $listed = $this->reader()->listedFor($this->agentOf($driver, $localId));

                $this->assertTrue($listed->has($localId), $driver);
                $this->assertFalse($listed->has($heldId), $driver);
            }
        }
    }

    public function test_the_sign_in_of_a_machine_is_offered_only_to_an_agent_there(): void
    {
        $localId = $this->ownAccountOf(Claude\TerminalDriver::class);
        $heldId = $this->heldAccount(new Claude\ClaudeAccountProvider(), 'Claude');

        $onMachine = $this->agentOf(Claude\TerminalDriver::class, $heldId);
        $inContainer = $this->agentOf(Claude\StreamJsonDriver::class, $heldId);

        $this->assertTrue($this->reader()->listedFor($onMachine)->has($localId));
        $this->assertFalse($this->reader()->listedFor($inContainer)->has($localId));
    }

    public function test_the_sign_in_of_another_user_is_offered_to_nobody(): void
    {
        $localId = $this->ownAccountOf(Claude\TerminalDriver::class);
        $heldId = $this->heldAccount(new Claude\ClaudeAccountProvider(), 'Claude');
        $agent = $this->agentOf(Claude\TerminalDriver::class, $heldId);
        $ownIds = $this->reader()->listedFor($agent)->keys()->all();

        $this->assertEqualsCanonicalizing([$localId, $heldId], $ownIds);

        $hasLocal = $this->asActor(
            $this->newActor(),
            fn (): bool => $this->reader()->listedFor($agent)->has($localId),
        );

        $this->assertFalse($hasLocal);
    }

    /**
     * An agent of the acting user on the driver and the account.
     *
     * @param  class-string<Driver>  $driver
     * @param  string  $accountId
     * @return AgentContract
     */
    private function agentOf(string $driver, string $accountId): AgentContract
    {
        $models = $this->domain(AccountProviderRegistry::class)->ofDriver($driver)->models();
        $model = $models->all()[0]->key();
        $data = CreateAgentData::new(driver: $driver, model: $model, effort: $models->defaultEffortKey());

        return $this->dispatch(new CreateAgentCommand($accountId, $data));
    }

    /**
     * The id of an account the driver's agent can start on: the sign-in of the user's machine, or a login of the journal.
     *
     * @param  class-string<Driver>  $driver
     * @return string
     */
    private function ownAccountOf(string $driver): string
    {
        $provider = $this->domain(AccountProviderRegistry::class)->ofDriver($driver);

        if ($driver::worksInAgentContainer()) {
            return $this->heldAccount($provider, 'Own');
        }

        $accountId = (string) Str::ulid();

        $this->current()->acting()->getOrCall($this->actor(...));
        $this->dispatch(new CreateLocalAccountCommand($accountId, CreateLocalAccountData::new($provider)));

        return $accountId;
    }

    /**
     * The accounts as the menu of the agent shows them, by their ids.
     *
     * @return array<string, AgentAccountChoiceData>
     */
    private function choicesOf(AgentContract $agent): array
    {
        return $this->reader()->listedFor($agent)
            ->map(static fn (AccountContract $one): AgentAccountChoiceData => AgentAccountChoiceData::forAgent($agent, $one))
            ->all();
    }

    private function reader(): AgentAccountReader
    {
        return $this->app->make(AgentAccountReader::class);
    }
}
