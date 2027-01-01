<?php

declare(strict_types=1);

namespace Tests\Http\Records;

use App\Http\Controllers\Records\ShowShareController;
use Domain\Documents\Tests\Support\SeedsDocuments;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\ReviewsSharedPages;

#[TestSubject(ShowShareController::class)]
final class ShowShareControllerTest extends EngineTestCase
{
    use ReviewsSharedPages;
    use SeedsDocuments;

    public function test_it_gives_the_open_link_in_a_private_answer_and_nothing_once_it_ended(): void
    {
        $this->sharePublicly();
        $this->actor();
        $document = $this->document();
        $this->issue($document->id, $this->press($this->reviewed($document->id)));
        $asked = ['type' => 'document', 'id' => $document->id, 'generation' => 1];
        $own = ['Sec-Fetch-Site' => 'same-origin'];

        $shown = $this->postJson(route('records.share.show'), $asked, $own)->assertOk()
            ->assertExactJson(['link' => self::PUBLIC_ORIGIN.'/view#'.self::FIRST_KEY]);

        $this->assertStringContainsString('no-store', (string) $shown->headers->get('Cache-Control'));
        $this->assertDatabaseMissing('request_log_entries', ['path' => '/share/show']);

        $this->end($document->id);

        $this->postJson(route('records.share.show'), $asked, $own)->assertExactJson(['link' => null]);
    }

    /**
     * Ends the first link of the document.
     */
    private function end(string $documentId): void
    {
        $this->post(
            route('records.share.end'),
            ['type' => 'document', 'id' => $documentId, 'generation' => 1],
            ['Sec-Fetch-Site' => 'same-origin'],
        );
    }
}
