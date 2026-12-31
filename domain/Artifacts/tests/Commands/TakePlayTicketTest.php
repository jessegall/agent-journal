<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use App\Engine\Options\Option;
use Domain\Artifacts\Commands\TakePlayTicket\TakePlayTicketCommand;
use Domain\Artifacts\Dto\PlayEntry;
use Domain\Artifacts\Enums\PlayTicketType;
use Domain\Artifacts\Models\ArtifactPlayTicket;
use Domain\Artifacts\Tests\Support\PlaysArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\HookDatabase;

#[TestSubject(TakePlayTicketCommand::class)]
final class TakePlayTicketTest extends EngineTestCase
{
    use PlaysArtifacts;
    use SeedsAccounts;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
    }

    public function test_a_ticket_opens_the_page_once_and_gives_the_ticket_of_its_frame_which_opens_once(): void
    {
        [$user, $id] = $this->playableDesign();
        $ticket = $this->pageTicket($user, $id);

        $entry = $this->take($ticket, PlayTicketType::Page, self::JOURNAL)->get();
        $frame = $entry->frameTicket->get();

        $this->assertSame(self::JOURNAL, $entry->journalOrigin);
        $this->assertSame(self::JOURNAL, ArtifactPlayTicket::journalOfFrame(hash('sha256', $frame))->get());

        $this->assertTrue($this->take($ticket, PlayTicketType::Page, self::JOURNAL)->isEmpty());
        $this->assertSame(self::JOURNAL, $this->take($frame, PlayTicketType::Frame, self::DOOR)->get()->journalOrigin);
        $this->assertTrue($this->take($frame, PlayTicketType::Frame, self::DOOR)->isEmpty());
        $this->assertSame(0, ArtifactPlayTicket::query()->count());
    }

    #[TestWith([PlayTicketType::Page, '', 'http://127.0.0.1:54710'])]
    #[TestWith([PlayTicketType::Page, 'null', 'http://127.0.0.1:54710'])]
    #[TestWith([PlayTicketType::Page, 'http://localhost', 'http://localhost'])]
    #[TestWith([PlayTicketType::Frame, 'http://localhost', 'http://127.0.0.1:54710'])]
    #[TestWith([PlayTicketType::Page, 'http://localhost:8000', 'http://127.0.0.1:54710'])]
    #[TestWith([PlayTicketType::Page, 'http://127.0.0.1:54710', 'http://127.0.0.1:54710'])]
    public function test_a_ticket_sent_from_or_to_another_address_or_as_another_type_opens_nothing_and_stays(
        PlayTicketType $type,
        string $origin,
        string $door,
    ): void {
        [$user, $id] = $this->playableDesign();
        $ticket = $this->pageTicket($user, $id);

        $taken = $this->dispatch(new TakePlayTicketCommand($ticket, $type, $origin, $door));

        $this->assertTrue($taken->isEmpty());
        $this->assertSame(1, ArtifactPlayTicket::query()->count());
    }

    public function test_a_ticket_older_than_a_minute_opens_nothing(): void
    {
        [$user, $id] = $this->playableDesign();
        $ticket = $this->pageTicket($user, $id);

        $this->travel(ArtifactPlayTicket::SECONDS + 1)->seconds();

        $this->assertTrue($this->take($ticket, PlayTicketType::Page, self::JOURNAL)->isEmpty());
    }

    public function test_of_two_that_ask_at_the_same_instant_one_gets_it(): void
    {
        [$user, $id] = $this->playableDesign();
        $ticket = $this->pageTicket($user, $id);

        HookDatabase::invalidateMigrationDigest(DB::connection());

        DB::commit();

        try {
            $other = DB::connectUsing('other_door', DB::connection()->getConfig());
            $byOther = 0;
            $asked = false;

            // The other one takes it between this one's read and its write, as both have found it there.
            DB::listen(static function (QueryExecuted $query) use ($other, $ticket, &$byOther, &$asked): void {
                if (! $asked && str_starts_with($query->sql, 'select * from "artifact_play_tickets"')) {
                    $asked = true;
                    $byOther = $other->table('artifact_play_tickets')->where('digest', hash('sha256', $ticket))->delete();
                }
            });

            $taken = $this->take($ticket, PlayTicketType::Page, self::JOURNAL);

            $this->assertSame(1, $byOther);
            $this->assertTrue($taken->isEmpty());
            $this->assertSame(0, ArtifactPlayTicket::query()->count());

            $other->disconnect();
        } finally {
            RefreshDatabaseState::$migrated = false;

            DB::beginTransaction();
        }
    }

    /**
     * @param  string  $ticket
     * @param  PlayTicketType  $type
     * @param  string  $origin
     * @return Option<PlayEntry>
     */
    private function take(string $ticket, PlayTicketType $type, string $origin): Option
    {
        return $this->dispatch(new TakePlayTicketCommand($ticket, $type, $origin, self::DOOR));
    }
}
