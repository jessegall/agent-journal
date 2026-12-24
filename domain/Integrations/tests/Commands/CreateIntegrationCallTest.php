<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Integrations\Commands\CreateIntegrationCall\CreateIntegrationCallCommand;
use Domain\Integrations\Commands\DeleteIntegrationAccount\DeleteIntegrationAccountCommand;
use Domain\Integrations\Data\CreateIntegrationCallData;
use Domain\Integrations\Enums\CallOutcome;
use Domain\Integrations\Models\IntegrationCall;
use Domain\Integrations\Tests\Support\SeedsServices;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;
use Tests\Support\PrunesRecords;

#[CommandTest(CreateIntegrationCallCommand::class)]
final class CreateIntegrationCallTest extends EngineTestCase
{
    use PrunesRecords;
    use SeedsServices;

    public function test_only_the_newest_calls_stay_and_none_after_the_integration_is_gone(): void
    {
        $this->fakeSecrets();

        $account = $this->weatherAccount($this->actor());

        foreach (['first', 'second', 'third'] as $action) {
            $data = CreateIntegrationCallData::new($account->actor_id, $action, CallOutcome::Done);

            $this->travel(1)->seconds();

            $this->dispatch(new CreateIntegrationCallCommand($account->id, $data));
        }

        $this->pruneKeeping(IntegrationCall::KEPT, 2);

        $this->assertSame(['third', 'second'], IntegrationCall::query()->newestFirst()->pluck('action')->all());

        $this->dispatch(new DeleteIntegrationAccountCommand($account->id));

        $this->assertSame(0, IntegrationCall::query()->count());
    }
}
