<?php

declare(strict_types=1);

namespace Tests\Http\Records;

use App\Http\Controllers\Records\IssueShareController;
use Domain\Documents\Tests\Support\SeedsDocuments;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\ReviewsSharedPages;

#[TestSubject(IssueShareController::class)]
final class IssueShareControllerTest extends EngineTestCase
{
    use ReviewsSharedPages;
    use SeedsDocuments;

    public function test_it_answers_the_receipt_beside_the_page_and_logs_nothing(): void
    {
        $this->sharePublicly();
        $this->actor();
        $document = $this->document();
        $reviewed = $this->reviewed($document->id);

        $this->post(route('records.share.issue'), [
            'type' => 'document',
            'id' => $document->id,
            'copyId' => $reviewed['copyId'],
            'manifestHash' => $reviewed['manifest'],
            'secret' => self::FIRST_KEY,
            'secretDigest' => hash('sha256', self::FIRST_KEY),
            'lifetime' => 7,
            'generation' => 0,
            'operationId' => (string) Str::uuid(),
        ], ['Sec-Fetch-Site' => 'same-origin'])
            ->assertRedirect()
            ->assertInertiaFlash('sharedLink.generation', 1);

        $this->assertDatabaseMissing('request_log_entries', ['path' => '/share/issue']);
    }
}
