<?php

declare(strict_types=1);

namespace Tests\Engine\Sharing;

use App\Engine\Records\Exceptions\SharedPageRefused;
use App\Engine\Records\Models\SharedCopy;
use App\Engine\Records\Models\SharedLink;
use App\Engine\Sharing\Commands\IssueSharedLink\IssueSharedLinkCommand;
use App\Engine\Sharing\Enums\ShareLifetime;
use Domain\Documents\Tests\Support\SeedsDocuments;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;
use Tests\Support\ReviewsSharedPages;

#[TestSubject(IssueSharedLinkCommand::class)]
final class IssueSharedLinkTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use ReviewsSharedPages;
    use SeedsDocuments;

    private const int MOST_QUERIES = 12;

    public function test_the_reviewed_page_gets_a_link_the_viewer_opens_and_only_the_seal_holds_the_key(): void
    {
        $this->sharePublicly();
        $person = $this->actor();
        $document = $this->document();
        $reviewed = $this->reviewed($document->id);

        $receipt = $this->issue($document->id, $this->press($reviewed));

        $link = SharedLink::query()->sole();
        $copy = SharedCopy::query()->sole();

        $this->assertSame([1, self::PUBLIC_ORIGIN], [$receipt->generation, $receipt->origin]);
        $this->assertSame($person->actorId(), $link->issuer_actor_id);
        $this->assertSame(hash('sha256', self::FIRST_KEY), $link->key_digest->get());
        $this->assertNotNull($copy->approved_at);
        $this->assertSame(1, $this->secrets->count());
        $this->assertStringNotContainsString(self::FIRST_KEY, json_encode(DB::table('shared_links')->get()));
        $this->assertCount(1, $this->viewerReads(self::FIRST_KEY));
    }

    public function test_making_a_link_asks_the_database_no_more_than_it_uses(): void
    {
        $this->sharePublicly();
        $this->actor();
        $document = $this->document();
        $press = $this->press($this->reviewed($document->id));

        $asked = $this->questionsOf(fn () => $this->issue($document->id, $press));

        $this->assertLessThanOrEqual(self::MOST_QUERIES, count($asked));
    }

    public function test_the_same_press_again_gives_the_same_receipt_and_seals_nothing_more(): void
    {
        $this->sharePublicly();
        $this->actor();
        $document = $this->document();
        $press = $this->press($this->reviewed($document->id));

        $first = $this->issue($document->id, $press);
        $again = $this->issue($document->id, $press);

        $this->assertEquals($first, $again);
        $this->assertSame(1, $this->secrets->count());
    }

    public function test_a_page_that_changed_since_its_review_and_a_damaged_one_are_refused_and_leave_no_seal(): void
    {
        $this->sharePublicly();
        $this->actor();
        $document = $this->document();
        $reviewed = $this->reviewed($document->id);

        $this->writeLater($document, 'Second text.');
        $this->assertRefused($document->id, $this->press($reviewed));

        $reviewed = $this->reviewed($document->id);
        $this->assertRefused($document->id, $this->press(['manifest' => str_repeat('a', 64)] + $reviewed));
        Storage::disk('shared-copies')->put("{$reviewed['copyId']}/1", '<p>Other</p>');
        $this->assertRefused($document->id, $this->press($reviewed));

        $this->assertSame(0, $this->secrets->count());
        $this->assertDatabaseCount('shared_links', 0);
    }

    public function test_replacing_takes_a_new_key_erases_the_old_seal_and_refuses_an_older_generation(): void
    {
        $this->sharePublicly();
        $this->actor();
        $document = $this->document();
        $this->issue($document->id, $this->press($this->reviewed($document->id)));
        $newKey = str_repeat('n', 43);

        $this->assertRefused($document->id, $this->press($this->reviewed($document->id), 0, $newKey));
        $receipt = $this->issue(
            $document->id,
            $this->press($this->reviewed($document->id), 1, $newKey, ShareLifetime::Never),
        );

        $this->assertSame(2, $receipt->generation);
        $this->assertTrue($receipt->expiresAt->isEmpty());
        $this->assertSame(1, $this->secrets->count());
        $this->assertSame([], $this->viewerReads(self::FIRST_KEY));
        $this->assertCount(1, $this->viewerReads($newKey));
        $this->assertDatabaseCount('shared_copies', 1);
    }

    public function test_a_key_another_link_has_a_guest_and_a_switch_that_is_off_are_refused(): void
    {
        $this->sharePublicly();
        $this->actor();
        $document = $this->document();
        $reviewed = $this->reviewed($document->id);
        $this->seededLink((string) Str::ulid(), ['key_digest' => hash('sha256', self::FIRST_KEY)]);

        $this->assertRefused($document->id, $this->press($reviewed));

        Auth::forgetGuards();

        $this->assertRefused($document->id, $this->press($reviewed, key: str_repeat('n', 43)));
        $this->assertSame(0, $this->secrets->count());
    }

    public function test_no_new_link_is_made_once_a_hundred_are_open_while_an_open_one_is_still_replaced(): void
    {
        $this->sharePublicly();
        $this->actor();
        $document = $this->document();
        $this->issue($document->id, $this->press($this->reviewed($document->id)));

        foreach (range(1, 99) as $number) {
            $this->seededLink((string) Str::ulid(), ['key_digest' => hash('sha256', (string) $number)]);
        }

        $other = $this->document('Another text.');

        $this->assertRefused($other->id, $this->press($this->reviewed($other->id), key: str_repeat('n', 43)));
        $this->assertSame(
            2,
            $this->issue($document->id, $this->press($this->reviewed($document->id), 1, str_repeat('m', 43)))
                ->generation,
        );
    }

    /**
     * The press is refused.
     */
    private function assertRefused(string $documentId, mixed $press): void
    {
        $this->assertThrows(fn () => $this->issue($documentId, $press), SharedPageRefused::class);
    }

    /**
     * What the viewer's login reads of the link with the key.
     *
     * @return list<object>
     */
    private function viewerReads(string $key): array
    {
        return DB::transaction(static function () use ($key): array {
            DB::statement('SET LOCAL ROLE artifact_viewer');

            try {
                return DB::select('SELECT * FROM artifact_viewer.read_copy(?, ?, ?, 1, NULL, NULL, ?, NULL)', [
                    hash('sha256', $key),
                    self::PUBLIC_ORIGIN,
                    'direct',
                    'fixture',
                ]);
            } finally {
                DB::statement('RESET ROLE');
            }
        });
    }
}
