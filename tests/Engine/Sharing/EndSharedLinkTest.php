<?php

declare(strict_types=1);

namespace Tests\Engine\Sharing;

use App\Engine\Records\Data\SharedLinkEndData;
use App\Engine\Records\Exceptions\SharedPageRefused;
use App\Engine\Records\RecordReference;
use App\Engine\Sharing\Commands\EndSharedLink\EndSharedLinkCommand;
use App\Engine\Sharing\Jobs\EraseShareSecret;
use Domain\Documents\Tests\Support\SeedsDocuments;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsSharedLinks;

#[TestSubject(EndSharedLinkCommand::class)]
final class EndSharedLinkTest extends EngineTestCase
{
    use SeedsDocuments;
    use SeedsSharedLinks;

    public function test_the_link_ends_once_keeps_its_row_and_has_its_sealed_key_erased(): void
    {
        Queue::fake([EraseShareSecret::class]);
        $this->actor();
        $document = $this->document();
        $seeded = $this->seededLink($document->id, ['key_reference' => 'seal-1']);

        $first = $this->end($document->id, 1);
        $again = $this->end($document->id, 1);

        $this->assertSame([true, 2], [$first->isEnded, $first->generation]);
        $this->assertSame([true, 2], [$again->isEnded, $again->generation]);
        $this->assertLinkEnded($seeded['link'], 'ended');
        Queue::assertPushed(EraseShareSecret::class, 1);
    }

    public function test_an_end_of_an_older_link_leaves_the_newer_one(): void
    {
        $this->actor();
        $document = $this->document();
        $seeded = $this->seededLink($document->id, ['generation' => 3]);

        $end = $this->end($document->id, 1);

        $this->assertSame([false, 3], [$end->isEnded, $end->generation]);
        $this->assertDatabaseHas('shared_links', ['id' => $seeded['link'], 'ended_at' => null]);
    }

    public function test_nobody_without_a_session_of_their_own_or_without_the_record_ends_it(): void
    {
        $this->actor();
        $document = $this->document();
        $seeded = $this->seededLink($document->id);

        $this->assertThrows(fn () => $this->end((string) Str::ulid(), 1), SharedPageRefused::class);

        Auth::forgetGuards();

        $this->assertThrows(fn () => $this->end($document->id, 1), SharedPageRefused::class);
        $this->assertLinkOpen($seeded['link']);
    }

    /**
     * Ends the link of the document of the generation.
     */
    private function end(string $documentId, int $generation): SharedLinkEndData
    {
        return $this->dispatch(new EndSharedLinkCommand(new RecordReference('document', $documentId), $generation));
    }
}
