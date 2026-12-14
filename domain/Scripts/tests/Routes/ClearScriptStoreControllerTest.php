<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Scripts\Commands\SetScriptStoreValue\SetScriptStoreValueCommand;
use Domain\Scripts\Data\SetScriptStoreValueData;
use Domain\Scripts\Http\Controllers\ClearScriptStoreController;
use Domain\Scripts\Tests\Support\SeedsScripts;
use PhpOption\None;
use PhpOption\Some;

#[Tests(ClearScriptStoreController::class)]
final class ClearScriptStoreControllerTest extends EngineTestCase
{
    use SeedsScripts;

    public function test_a_post_clears_the_store_of_the_script(): void
    {
        $this->actor();

        $script = $this->script();

        $data = SetScriptStoreValueData::from([
            'name' => 'runs',
            'value' => [
                'value' => 2,
            ],
        ]);

        $this->dispatch(new SetScriptStoreValueCommand(new Some($script->id), None::create(), None::create(), $data));

        $this->post(route('scripts.store.clear', ['script' => $script->id]))->assertRedirect();

        $this->assertDatabaseMissing('script_store_values', ['script_id' => $script->id]);
    }
}
