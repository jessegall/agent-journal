<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Documents\Http\Controllers\CreateDocumentController;

#[Tests(CreateDocumentController::class)]
final class CreateDocumentControllerTest extends EngineTestCase
{
    public function test_a_post_creates_the_document_and_goes_back(): void
    {
        $this->actor();

        $this->from(route('documents.index'))->post(route('documents.store'), [
            'title' => 'Notes',
            'abstract' => 'How the setup runs.',
            'body' => 'The setup connects a project.',
        ])->assertRedirect(route('documents.index'));

        $this->assertDatabaseHas('documents', ['title' => 'Notes']);
    }

    public function test_a_post_without_its_fields_comes_back_with_errors(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->from(route('documents.index'))->post(route('documents.store'), [])->assertSessionHasErrors('title');

        $this->assertDatabaseCount('documents', 0);
    }
}
