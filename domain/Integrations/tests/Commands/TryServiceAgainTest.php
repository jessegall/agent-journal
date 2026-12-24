<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\Exceptions\RecordMissing;
use App\Engine\Records\RecordReference;
use Domain\Automation\Dto\ServiceStanding;
use Domain\Automation\Enums\ServiceState;
use Domain\Automation\Support\ServiceRegistry;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Integrations\Commands\CreateDescribedService\CreateDescribedServiceCommand;
use Domain\Integrations\Commands\TryServiceAgain\TryServiceAgainCommand;
use Domain\Integrations\Data\ActionChoiceData;
use Domain\Integrations\Exceptions\ActionRefused;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\IntegrationCall;
use Domain\Integrations\Tests\Support\SeedsProposals;
use Illuminate\Support\Facades\Http;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(TryServiceAgainCommand::class)]
final class TryServiceAgainTest extends EngineTestCase
{
    use SeedsProposals;

    /**
     * What the service offers: one action that reads without being given anything.
     */
    private const array PATHS = ['/cities' => ['get' => [
        'operationId' => 'cities',
        'summary' => 'List the cities',
    ]]];

    public function test_a_service_that_gave_no_answer_is_connected_again_once_it_does(): void
    {
        $this->startProposing();

        $account = $this->accountWith(self::PATHS);

        Http::fakeSequence()->push('', 503)->push(['cities' => ['Delft']]);

        $this->tryAgain($account, $this->user);

        $silent = $this->standing();

        $this->assertSame(ServiceState::NoAnswer, $silent->state);

        foreach ($silent->action as $action) {
            $this->actingAs($this->user);
            $this->post($action->href->get())->assertSessionHasNoErrors();
        }

        $this->assertSame(ServiceState::Connected, $this->standing()->state);
        $this->assertTrue($this->standing()->action->isEmpty());
        $this->assertSame(2, IntegrationCall::query()->count());
    }

    public function test_nobody_else_tries_it(): void
    {
        $this->startProposing();

        $account = $this->accountWith(self::PATHS);

        Http::fake();

        $this->assertThrows(fn () => $this->tryAgain($account, $this->newActor()), RecordMissing::class);

        Http::assertNothingSent();
    }

    public function test_one_without_an_action_that_only_reads_is_never_called(): void
    {
        $this->startProposing();

        $account = $this->weatherAccount($this->user);

        Http::fake();

        $this->assertThrows(fn () => $this->tryAgain($account, $this->user), ActionRefused::class);

        Http::assertNothingSent();
    }

    /**
     * Tries the service of the account again as the actor.
     */
    private function tryAgain(IntegrationAccount $account, Actor $actor): void
    {
        $this->asActor($actor, fn () => $this->dispatch(new TryServiceAgainCommand($this->serviceOf($account)->id)));
    }

    /**
     * How the only integration of the user stands in their chat.
     */
    private function standing(): ServiceStanding
    {
        $chat = RecordReference::to(Inbox::class, $this->chatId);

        return $this->app->make(ServiceRegistry::class)->offeredIn($chat)[0];
    }

    /**
     * An account of the user whose service offers these paths.
     *
     * @param  array<string, mixed>  $paths
     * @return IntegrationAccount
     */
    private function accountWith(array $paths): IntegrationAccount
    {
        $draft = $this->weatherDraft($this->weatherSpecification(['paths' => $paths]));
        $service = $draft->toService('Weather', ActionChoiceData::from(['isAll' => true]));

        $this->asActor($this->user, fn () => $this->dispatch(new CreateDescribedServiceCommand($service)));

        return IntegrationAccount::query()->findOrFail($draft->accountId);
    }
}
