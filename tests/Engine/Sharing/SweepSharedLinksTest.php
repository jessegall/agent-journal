<?php

declare(strict_types=1);

namespace Tests\Engine\Sharing;

use App\Engine\Sharing\Commands\SweepSharedLinks\SweepSharedLinksCommand;
use App\Engine\Sharing\Jobs\EraseShareSecret;
use Domain\Documents\Tests\Support\SeedsDocuments;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsSharedLinks;

#[TestSubject(SweepSharedLinksCommand::class)]
final class SweepSharedLinksTest extends EngineTestCase
{
    use SeedsDocuments;
    use SeedsSharedLinks;

    public function test_an_expired_link_and_one_whose_record_a_bulk_delete_took_end_and_the_others_stay(): void
    {
        $this->actor();
        $kept = $this->seededLink($this->document()->id, ['key_digest' => str_repeat('1', 64)]);
        $expired = $this->seededLink($this->document()->id, [
            'key_digest' => str_repeat('2', 64),
            'expires_at' => '2000-01-01 00:00:00',
        ]);
        $orphan = $this->seededLink((string) Str::ulid(), ['key_digest' => str_repeat('3', 64)]);

        $this->dispatch(new SweepSharedLinksCommand());

        $this->assertLinkOpen($kept['link']);
        $this->assertLinkEnded($expired['link'], 'expired');
        $this->assertLinkEnded($orphan['link'], 'record_gone');
        $this->assertDatabaseHas('shared_copies', ['id' => $kept['copy']]);
        $this->assertDatabaseMissing('shared_copies', ['id' => $expired['copy']]);
        $this->assertDatabaseMissing('shared_copies', ['id' => $orphan['copy']]);
    }

    #[WritesRecords('A link ended while its key could not be erased.')]
    public function test_the_key_of_an_ended_link_is_erased_again_until_it_is_gone(): void
    {
        Queue::fake([EraseShareSecret::class]);
        $this->actor();
        $seeded = $this->seededLink($this->document()->id, ['key_reference' => 'seal-1']);
        DB::table('shared_links')->where('id', $seeded['link'])->update(['ended_at' => now(), 'key_digest' => null]);

        $this->dispatch(new SweepSharedLinksCommand());

        Queue::assertPushed(
            EraseShareSecret::class,
            static fn (EraseShareSecret $job): bool => $job->secretReference === 'seal-1' && $job->tries === 1,
        );
    }
}
