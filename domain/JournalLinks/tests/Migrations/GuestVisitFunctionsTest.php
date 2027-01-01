<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Migrations;

use Domain\JournalLinks\Tests\Support\SeedsGuestChats;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/JournalLinks/database/migrations/2028_01_10_130000_let_a_guest_ask_to_join_and_watch.php')]
final class GuestVisitFunctionsTest extends EngineTestCase
{
    use SeedsGuestChats;

    public function test_the_newest_tab_takes_over_and_leaving_ends_access_at_once(): void
    {
        $this->startGuestChat();
        $this->joinGuest();

        $this->assertSame('open', $this->watch(str_repeat('a', 43), true));
        $this->assertSame('open', $this->watch(str_repeat('b', 43), true));
        $this->assertSame('replaced', $this->watch(str_repeat('a', 43), false));

        $left = $this->asGuest('SELECT guest_chat.leave(?, ?, ?, ?, ?) AS answer', $this->visit());

        $this->assertTrue($left[0]->answer);
        $this->assertSame('ended', $this->watch(str_repeat('b', 43), false));
    }

    /**
     * @return list<string>
     */
    private function visit(): array
    {
        return [self::HANDLE, hash('sha256', self::SESSION), 'https://journal.example', 'direct', 'build'];
    }

    private function watch(string $tab, bool $claims): string
    {
        $values = [...$this->visit(), $tab, $claims ? 'true' : 'false'];

        return $this->asGuest('SELECT state FROM guest_chat.watch(?, ?, ?, ?, ?, ?, ?)', $values)[0]->state;
    }

    /**
     * @param  list<string>  $values
     * @return list<object>
     */
    private function asGuest(string $query, array $values): array
    {
        return DB::transaction(static function () use ($query, $values): array {
            DB::unprepared('SET LOCAL ROLE guest_chat');

            $rows = DB::select($query, $values);

            DB::unprepared('RESET ROLE');

            return $rows;
        });
    }
}
