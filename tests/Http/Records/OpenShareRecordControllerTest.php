<?php

declare(strict_types=1);

namespace Tests\Http\Records;

use App\Http\Controllers\Records\OpenShareRecordController;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Documents\Commands\DraftDocument\DraftDocumentCommand;
use Domain\Documents\Tests\Support\SeedsDocuments;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(OpenShareRecordController::class)]
final class OpenShareRecordControllerTest extends EngineTestCase
{
    use SeedsDocuments;
    use SeedsInbox;

    public function test_it_opens_the_share_dialog_of_a_document_and_records_no_request(): void
    {
        $this->actor();

        $document = $this->document();

        $this->share([
            'type' => 'document',
            'id' => $document->id,
        ])
            ->assertRedirect()
            ->assertInertiaFlash('dialog.recordId', "document:{$document->id}");

        $this->assertDatabaseMissing('request_log_entries', ['path' => '/share']);
    }

    public function test_a_draft_of_somebody_else_a_record_that_is_not_there_and_an_unknown_type_are_not_found(): void
    {
        $this->actor();

        $draft = $this->dispatch(new DraftDocumentCommand());

        $this->actor();

        $asked = [
            [
                'type' => 'document',
                'id' => $draft->id,
            ],
            [
                'type' => 'document',
                'id' => '01kaaaaaaaaaaaaaaaaaaaaaaa',
            ],
            [
                'type' => 'nothing',
                'id' => $draft->id,
            ],
        ];

        foreach ($asked as $one) {
            $this->assertThrows(fn () => $this->share($one), NotFoundHttpException::class);
        }
    }

    public function test_a_record_that_belongs_to_nobody_has_no_share(): void
    {
        $user = $this->actor();
        $inbox = $this->openInbox('Talk', [$user]);

        $this->assertThrows(
            fn () => $this->share([
                'type' => 'inbox',
                'id' => $inbox->id,
            ]),
            NotFoundHttpException::class,
        );
    }

    public function test_a_class_name_an_address_or_one_field_more_is_refused(): void
    {
        $this->actor();

        $document = $this->document();

        $asked = [
            [
                'type' => 'Domain\\Documents\\Models\\Document',
                'id' => $document->id,
            ],
            [
                'type' => 'document',
                'id' => 'https://journal.example/documents',
            ],
            [
                'type' => 'document',
                'id' => $document->id,
                'action' => 'issue',
            ],
        ];

        foreach ($asked as $one) {
            $this->assertThrows(fn () => $this->share($one), ValidationException::class);
        }
    }

    public function test_a_request_from_another_site_finds_nothing(): void
    {
        $this->actor();

        $document = $this->document();

        $this->withExceptionHandling()
            ->post(route('records.share'), [
                'type' => 'document',
                'id' => $document->id,
            ], ['Sec-Fetch-Site' => 'same-site'])
            ->assertNotFound();
    }

    /**
     * @param  array<string, string>  $asked
     * @return TestResponse
     */
    private function share(array $asked): TestResponse
    {
        return $this->post(route('records.share'), $asked, ['Sec-Fetch-Site' => 'same-origin']);
    }
}
