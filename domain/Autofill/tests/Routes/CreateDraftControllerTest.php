<?php

declare(strict_types=1);

namespace Domain\Autofill\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Enums\DialogDraftStatus;
use Domain\Autofill\Http\Controllers\CreateDraftController;
use Domain\Autofill\Models\Draft;

#[Tests(CreateDraftController::class)]
final class CreateDraftControllerTest extends EngineTestCase
{
    public function test_a_sentence_creates_a_draft_that_is_refused_without_an_account(): void
    {
        $this->actor();

        $response = $this->from('/tasks')->post('/drafts', [
            'dialog' => 'tasks.create',
            'sentence' => 'Fix the login page by Friday',
            'fields' => [
                [
                    'name' => 'title',
                    'label' => 'Title',
                ],
            ],
        ]);

        $draft = Draft::query()->firstOrFail();

        $response->assertRedirect("/tasks?draft={$draft->id}");
        $this->assertSame(DialogDraftStatus::Refused, $draft->status);
        $this->assertTrue($draft->refusal->isDefined());
    }
}
