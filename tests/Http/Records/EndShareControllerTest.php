<?php

declare(strict_types=1);

namespace Tests\Http\Records;

use App\Http\Controllers\Records\EndShareController;
use Domain\Documents\Tests\Support\SeedsDocuments;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsSharedLinks;

#[TestSubject(EndShareController::class)]
final class EndShareControllerTest extends EngineTestCase
{
    use SeedsDocuments;
    use SeedsSharedLinks;

    public function test_it_ends_the_link_answers_how_it_stands_and_stays_out_of_the_request_log(): void
    {
        $this->actor();
        $document = $this->document();
        $seeded = $this->seededLink($document->id);

        $this->end(['type' => 'document', 'id' => $document->id, 'generation' => 1])
            ->assertRedirect()
            ->assertInertiaFlash('sharedLinkEnd.isEnded', true);

        $this->assertLinkEnded($seeded['link'], 'ended');
        $this->assertDatabaseMissing('request_log_entries', ['path' => '/share/end']);
    }

    public function test_a_hidden_record_is_not_found_and_other_fields_are_refused(): void
    {
        $this->actor();
        $document = $this->document();
        $reference = ['type' => 'document', 'id' => (string) Str::ulid(), 'generation' => 1];

        $this->assertThrows(fn () => $this->end($reference), NotFoundHttpException::class);
        $this->assertThrows(
            fn () => $this->end([...$reference, 'id' => $document->id, 'action' => 'issue']),
            ValidationException::class,
        );
    }

    public function test_a_request_of_another_page_finds_nothing(): void
    {
        $this->actor();
        $seeded = $this->seededLink($this->document()->id);

        $this->assertThrows(
            fn () => $this->postJson(route('records.share.end'), [], ['Sec-Fetch-Site' => 'cross-site']),
            NotFoundHttpException::class,
        );
        $this->assertLinkOpen($seeded['link']);
    }

    /**
     * Asks to end a link, as a page of the journal does.
     *
     * @param  array<string, mixed>  $asked
     * @return TestResponse
     */
    private function end(array $asked): TestResponse
    {
        return $this->post(route('records.share.end'), $asked, ['Sec-Fetch-Site' => 'same-origin']);
    }
}
