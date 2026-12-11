<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\DocumentsStore;
use Domain\Documents\Http\Controllers\UpdateDocumentController;
use Domain\Documents\Resources\DocumentResource;

#[Tests(UpdateDocumentController::class)]
final class UpdateDocumentControllerTest extends EngineTestCase
{
    public function test_a_post_saves_the_document_and_goes_back(): void
    {
        $document = $this->document();

        $response = $this->from("/documents/{$document->id}")
            ->post("/documents/{$document->id}", ['title' => 'Design', 'abstract' => 'How', 'body' => 'Rewritten.']);

        $response->assertRedirect("/documents/{$document->id}")->assertInertiaFlash('notice', $document->savedNotice());
        $this->assertDatabaseHas('documents', ['id' => $document->id, 'title' => 'Design', 'body' => 'Rewritten.']);
    }

    public function test_a_post_settles_the_document(): void
    {
        $document = $this->document();

        $this->post("/documents/{$document->id}?status=settled");

        $this->assertDatabaseHas('documents', ['id' => $document->id, 'status' => 'settled']);
    }

    private function document(): DocumentResource
    {
        return $this->domain(DocumentsStore::class)->create($this->actor(), new CreateDocumentData('Plan', 'What', 'Draft.'));
    }
}
