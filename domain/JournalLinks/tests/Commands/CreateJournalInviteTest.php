<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Commands;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\JournalLinks\Commands\CreateJournalInvite\CreateJournalInviteCommand;
use Domain\JournalLinks\Data\CreateJournalInviteData;
use Domain\JournalLinks\Data\MadeInviteData;
use Domain\JournalLinks\Events\JournalInviteCreated;
use Domain\JournalLinks\Exceptions\JournalLinkRefused;
use Domain\JournalLinks\Models\JournalInvite;
use Domain\JournalLinks\Support\InviteLifetime;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(CreateJournalInviteCommand::class)]
final class CreateJournalInviteTest extends EngineTestCase
{
    public function test_the_link_is_given_once_and_only_its_digest_is_kept(): void
    {
        config(['app.url' => 'https://journal.example']);

        $this->actor();

        $this->recordEvents();

        $made = $this->made();

        $this->assertStringStartsWith('https://journal.example/journal-invites/', $made->link);

        $code = basename($made->link);
        $stored = json_encode(DB::table('journal_invites')->sole(), JSON_THROW_ON_ERROR);

        $this->assertStringNotContainsString($code, $stored);
        $this->assertSame($made->id, JournalInvite::query()->withCode($code)->sole()->id);
        $this->assertRaised(JournalInviteCreated::class);
    }

    #[TestWith(['https://8.8.8.8'])]
    #[TestWith(['http://localhost'])]
    #[TestWith(['https://localhost'])]
    #[TestWith(['https://192.168.1.20'])]
    #[TestWith(['https://journal.local'])]
    #[TestWith(['http://journal.example'])]
    #[TestWith(['https://journal.example:8443'])]
    #[TestWith(['https://ada:key@journal.example'])]
    public function test_a_journal_nobody_can_reach_makes_no_invite(string $address): void
    {
        config(['app.url' => $address]);

        $this->actor();

        $this->assertThrows($this->made(...), JournalLinkRefused::class);
        $this->assertSame(0, JournalInvite::query()->count());
    }

    #[TestWith([1, 0])]
    #[TestWith([48, 48])]
    #[TestWith([24, null])]
    #[TestWith([168, 9000])]
    public function test_an_invite_works_as_long_as_the_setting_says_within_an_hour_and_a_week(
        int $hours,
        int|null $set,
    ): void {
        config(['app.url' => 'https://journal.example']);

        $this->actor();

        $this->freezeSecond();

        if ($set !== null) {
            $this->dispatch(new UpdateSettingCommand(InviteLifetime::HOURS, $set));
        }

        $this->assertTrue(now()->addHours($hours)->equalTo($this->made()->expiresAt));
    }

    public function test_the_chat_an_invite_opens_has_a_name(): void
    {
        foreach (['', '   ', str_repeat('a', 121)] as $label) {
            $this->assertThrows(static fn () => CreateJournalInviteData::new($label), ValidationException::class);
        }
    }

    /**
     * An invite the acting user makes.
     */
    private function made(): MadeInviteData
    {
        return $this->dispatch(new CreateJournalInviteCommand(CreateJournalInviteData::new('Website')));
    }
}
