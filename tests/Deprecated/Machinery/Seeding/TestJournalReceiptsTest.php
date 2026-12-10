<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Seeding;

use App\Deprecated\Settings\Commands\SetSetting\SetSettingCommand;
use App\Deprecated\Settings\Dtos\SettingReference;
use App\Deprecated\Settings\Dtos\TextSettingValue;
use App\Deprecated\Settings\Setting\SettingRegistry;
use App\Deprecated\Shell\Enums\ReceiptStatus;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\TestCase;

/**
 * The journal reads the receipt a keyed command left for the actor in place, and another actor sees none of it.
 */
#[TestsMachinery(TestJournal::class)]
final class TestJournalReceiptsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_keyed_command_leaves_a_completed_receipt_that_replays_its_reply(): void
    {
        $this->journal->owner();
        $command = new SetSettingCommand(
            new SettingReference(SettingRegistry::CORE, 'display_name'),
            new TextSettingValue('Renamed'),
            0,
        );
        $reply = $this->journal->run($command, 'key-1')->get();

        $receipt = $this->journal->commandReceipt($command, 'key-1');

        $this->journal->assertReceiptStatus($receipt, ReceiptStatus::Completed)->assertReplayedReply($receipt, $reply);
    }

    public function test_another_user_sees_no_receipt_under_the_same_key(): void
    {
        $this->journal->owner()->user('Sam');
        $command = new SetSettingCommand(
            new SettingReference(SettingRegistry::CORE, 'display_name'),
            new TextSettingValue('Renamed'),
            0,
        );
        $this->journal->run($command, 'key-1');

        $this->journal->actAs('Sam')->assertNoReceipt($command, 'key-1');
    }
}
