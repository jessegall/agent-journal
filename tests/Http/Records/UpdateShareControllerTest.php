<?php

declare(strict_types=1);

namespace Tests\Http\Records;

use App\Http\Controllers\Records\UpdateShareController;
use Domain\Documents\Tests\Support\SeedsDocuments;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\ReviewsSharedPages;

#[TestSubject(UpdateShareController::class)]
final class UpdateShareControllerTest extends EngineTestCase
{
    use ReviewsSharedPages;
    use SeedsDocuments;

    public function test_it_swaps_the_page_and_answers_the_receipt(): void
    {
        $this->sharePublicly();
        $this->actor();
        $document = $this->document();
        $this->issue($document->id, $this->press($this->reviewed($document->id)));
        $reviewed = $this->reviewed($document->id);

        $this->post(route('records.share.update'), [
            'type' => 'document',
            'id' => $document->id,
            'copyId' => $reviewed['copyId'],
            'manifestHash' => $reviewed['manifest'],
            'generation' => 1,
            'operationId' => (string) Str::uuid(),
        ], ['Sec-Fetch-Site' => 'same-origin'])
            ->assertRedirect()
            ->assertInertiaFlash('sharedLink.generation', 2);

        $this->assertDatabaseMissing('request_log_entries', ['path' => '/share/update']);
    }
}
