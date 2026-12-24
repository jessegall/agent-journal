<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Integrations\Commands\CreateDescribedService\CreateDescribedServiceCommand;
use Domain\Integrations\Data\ActionChoiceData;
use Domain\Integrations\Events\IntegrationAccountCreated;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Tests\Support\SeedsServices;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(CreateDescribedServiceCommand::class)]
final class CreateDescribedServiceTest extends EngineTestCase
{
    use SeedsServices;

    public function test_the_account_is_its_makers_and_holds_only_a_reference_to_the_sign_in(): void
    {
        $secrets = $this->fakeSecrets();
        $owner = $this->actor();

        $this->recordEvents();

        $account = $this->weatherAccount($owner);

        $this->assertSame($owner->actorId(), $account->owner_actor_id);
        $this->assertTrue($secrets->holds($account->secret_reference->get()));
        $this->assertRaisedTimes(IntegrationAccountCreated::class, 1);
    }

    public function test_a_service_anyone_may_use_has_no_sign_in(): void
    {
        $this->actor();

        $draft = $this->weatherDraft($this->weatherSpecification(['security' => [['key' => []], []]]))->withoutSignIn();
        $service = $draft->toService('Weather', ActionChoiceData::from(['isAll' => true]));

        $this->dispatch(new CreateDescribedServiceCommand($service));

        $account = IntegrationAccount::query()->findOrFail($draft->accountId);

        $this->assertTrue($account->secret_reference->isEmpty());
        $this->assertSame([], $this->serviceOf($account)->definition->actions[0]->signIn);
    }
}
