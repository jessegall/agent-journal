<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Routes;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Scripts\Commands\SetScriptStoreValue\SetScriptStoreValueCommand;
use Domain\Scripts\Data\SetScriptStoreValueData;
use Domain\Scripts\Http\Controllers\ClearAgentStoreController;

#[Tests(ClearAgentStoreController::class)]
final class ClearAgentStoreControllerTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_a_post_clears_what_scripts_keep_for_the_agent(): void
    {
        $this->actor();

        $agent = $this->agentOn($this->codexAccount('Store'));

        $data = SetScriptStoreValueData::from([
            'name' => 'reviews',
            'value' => [
                'value' => 1,
            ],
        ]);

        $this->dispatch(new SetScriptStoreValueCommand(None::create(), new Some($agent->actorId), None::create(), $data));

        $this->post(route('agents.store.clear', ['agent' => $agent->id]))->assertRedirect();

        $this->assertDatabaseCount('script_store_values', 0);
    }
}
