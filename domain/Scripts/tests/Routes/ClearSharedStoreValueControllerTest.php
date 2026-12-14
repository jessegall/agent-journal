<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Scripts\Commands\SetScriptStoreValue\SetScriptStoreValueCommand;
use Domain\Scripts\Data\SetScriptStoreValueData;
use Domain\Scripts\Http\Controllers\ClearSharedStoreValueController;
use Domain\Scripts\Tests\Support\SeedsScripts;
use PhpOption\None;

#[Tests(ClearSharedStoreValueController::class)]
final class ClearSharedStoreValueControllerTest extends EngineTestCase
{
    use SeedsScripts;

    public function test_a_post_clears_the_shared_value(): void
    {
        $this->actor();

        $script = $this->script();

        $data = SetScriptStoreValueData::from([
            'name' => 'reviews',
            'value' => [
                'value' => 4,
            ],
        ]);

        $shared = $this->dispatch(new SetScriptStoreValueCommand(None::create(), None::create(), None::create(), $data));

        $this->post(route('scripts.store.clear-shared', [
            'script' => $script->id,
            'storeValue' => $shared->id,
        ]))->assertRedirect();

        $this->assertDatabaseCount('script_store_values', 0);
    }
}
