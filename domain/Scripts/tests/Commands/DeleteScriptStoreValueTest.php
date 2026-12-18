<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Commands;

use App\Engine\Options\None;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Scripts\Commands\DeleteScriptStoreValue\DeleteScriptStoreValueCommand;
use Domain\Scripts\Commands\SetScriptStoreValue\SetScriptStoreValueCommand;
use Domain\Scripts\Data\SetScriptStoreValueData;

#[CommandTest(DeleteScriptStoreValueCommand::class)]
final class DeleteScriptStoreValueTest extends EngineTestCase
{
    public function test_the_value_goes(): void
    {
        $this->actor();

        $data = SetScriptStoreValueData::from([
            'name' => 'reviews',
            'value' => [
                'value' => 3,
            ],
        ]);

        $storeValue = $this->dispatch(new SetScriptStoreValueCommand(None::create(), None::create(), None::create(), $data));

        $this->dispatch(new DeleteScriptStoreValueCommand($storeValue->id));

        $this->assertDatabaseCount('script_store_values', 0);
    }
}
