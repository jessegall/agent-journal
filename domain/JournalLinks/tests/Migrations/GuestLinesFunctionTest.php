<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Migrations;

use App\Engine\Options\Some;
use Domain\JournalLinks\Tests\Support\SeedsGuestChats;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/JournalLinks/database/migrations/2028_01_10_170000_order_what_a_guest_reads_by_time.php')]
final class GuestLinesFunctionTest extends EngineTestCase
{
    use SeedsGuestChats;

    private const array ASKED = ['https://journal.example', 'direct', 'build'];

    public function test_a_guest_reads_only_what_came_after_it_joined(): void
    {
        $this->startGuestChat();
        $before = $this->typed('Before the guest');
        $this->joinGuest($before->number);
        $this->typed('After the guest');

        $this->assertSame(['After the guest'], $this->read(self::SESSION));
        $this->assertSame([], $this->read(self::HANDLE));
    }

    public function test_a_guest_reads_no_message_whose_writer_did_not_see_the_guest(): void
    {
        $this->startGuestChat();
        $this->joinGuest();
        $this->typed('Written before the page showed the guest', new Some([]));
        $this->typed('Written to the guest too');

        $this->assertSame(['Written to the guest too'], $this->read(self::SESSION));
    }

    public function test_another_address_door_or_program_gets_nothing(): void
    {
        $this->startGuestChat();
        $this->joinGuest();
        $this->typed('Said to the guest');

        $this->assertSame([], $this->read(self::SESSION, asked: ['https://elsewhere.example', 'direct', 'build']));
        $this->assertSame([], $this->read(self::SESSION, asked: ['https://journal.example', 'tunnel', 'build']));
        $this->assertSame([], $this->read(self::SESSION, asked: ['https://journal.example', 'direct', 'other']));
    }

    #[WritesRecords('the state time and the guest program leave behind')]
    public function test_a_lapsed_lease_an_ended_link_and_a_visit_that_is_over_get_nothing(): void
    {
        $this->startGuestChat();
        $this->joinGuest();
        $this->typed('Said to the guest');

        foreach ([['journal_guest_lease', 'leased_until'], ['journal_guest_links', 'ends_at']] as [$table, $column]) {
            $kept = DB::table($table)->value($column);
            DB::table($table)->update([$column => now()->subMinute()]);
            $this->assertSame([], $this->read(self::SESSION), $column);
            DB::table($table)->update([$column => $kept]);
        }

        $this->assertSame(['Said to the guest'], $this->read(self::SESSION));
        DB::table('journal_guest_links')->update(['ended_at' => now()]);
        $this->assertSame([], $this->read(self::SESSION));
    }

    public function test_the_place_of_a_line_is_its_time_and_older_ones_come_before_it(): void
    {
        $this->startGuestChat();
        $this->joinGuest();
        $this->typed('First');
        $this->typed('Second');

        [$first, $second] = $this->places();

        $this->assertGreaterThan(1_000_000_000_000_000, $first);
        $this->assertGreaterThan($first, $second);
        $this->assertSame(['First'], $this->read(self::SESSION, $second));
    }

    public function test_the_login_of_the_guest_program_reads_no_table(): void
    {
        $tables = [
            'journal_guest_lines', 'journal_guest_links', 'journal_guest_requests', 'journal_guest_lease', 'messages',
        ];

        foreach ($tables as $table) {
            $this->assertSame('42501', $this->refusalOfReading($table), $table);
        }
    }

    /**
     * The database's code for what it says when the login reads the table.
     */
    private function refusalOfReading(string $table): string
    {
        try {
            DB::transaction(static function () use ($table): void {
                DB::unprepared('SET LOCAL ROLE guest_chat');
                DB::select("SELECT * FROM public.{$table}");
            });
        } catch (QueryException $refused) {
            return (string) $refused->getCode();
        }

        return '';
    }

    /**
     * What the function gives the guest program for the session.
     *
     * @param  string  $session
     * @param  ?int  $before
     * @param  list<string>  $asked  the address, the door and the program that ask
     * @return list<string>
     */
    private function read(string $session, int|null $before = null, array $asked = self::ASKED): array
    {
        return array_column($this->rows($session, $before, $asked), 'body');
    }

    /**
     * The places of the lines the function gives.
     *
     * @return list<int>
     */
    private function places(): array
    {
        return array_column($this->rows(self::SESSION), 'position');
    }

    /**
     * The rows of the function for the session, before a place or the newest.
     *
     * @return list<object>
     */
    private function rows(string $session, int|null $before = null, array $asked = self::ASKED): array
    {
        $digest = hash('sha256', $session);
        $values = [self::HANDLE, $digest, ...$asked, $before];

        return DB::transaction(static function () use ($values): array {
            DB::unprepared('SET LOCAL ROLE guest_chat');

            $rows = DB::select('SELECT position, body FROM guest_chat.lines(?, ?, ?, ?, ?, ?)', $values);

            DB::unprepared('RESET ROLE');

            return $rows;
        });
    }
}
