<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Routes;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Scripts\Commands\SetScriptStoreValue\SetScriptStoreValueCommand;
use Domain\Scripts\Data\SetScriptStoreValueData;
use Domain\Scripts\Data\StoreValueData;
use Domain\Scripts\Http\Controllers\ClearUserStoreController;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ClearUserStoreController::class)]
final class ClearUserStoreControllerTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_a_post_clears_what_scripts_keep_for_you_and_leaves_an_agent_s_values(): void
    {
        $you = $this->actor();
        $agent = $this->agentOn($this->codexAccount('Store'));

        $data = SetScriptStoreValueData::new('visits', StoreValueData::from(['value' => 1]));

        $this->dispatch(
            new SetScriptStoreValueCommand(None::create(), new Some($you->actorId()), None::create(), $data),
        );

        $this->dispatch(
            new SetScriptStoreValueCommand(None::create(), new Some($agent->actorId), None::create(), $data),
        );

        $this->post(route('settings.store.clear'))->assertRedirect();

        $this->assertDatabaseCount('script_store_values', 1);
        $this->assertDatabaseHas('script_store_values', ['actor_id' => $agent->actorId]);
    }
}
