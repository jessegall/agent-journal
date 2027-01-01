<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Documents\Commands\UpdateDocument\UpdateDocumentCommand;
use Domain\Documents\Data\UpdateDocumentData;
use Domain\Documents\Support\ShownDocumentSource;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Data\QuestionAnswerData;
use Domain\Questions\Enums\ShownType;
use Domain\Questions\Models\Question;
use Domain\Questions\QuestionsDomain;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShownDocumentSource::class)]
#[RequiresOptionalDomain(QuestionsDomain::class)]
final class ShownDocumentSourceTest extends EngineTestCase
{
    use SeedsDocuments;

    public function test_a_document_is_shown_with_the_address_of_its_page_while_it_is_there(): void
    {
        $actor = $this->actor();
        $document = $this->document();
        $source = $this->app->make(ShownDocumentSource::class);

        $this->assertSame(ShownType::Document, $source->shownTo($document->id, $actor)->get()->type);
        $this->assertTrue($source->shownTo('01missing', $actor)->isEmpty());

        $addresses = $source->addressesOf([$document->id, '01missing']);

        $this->assertSame([$document->id], array_keys($addresses));
        $this->assertSame(route('documents.show', $document->id), $addresses[$document->id]->get());
    }

    public function test_a_question_keeps_opening_the_text_it_showed(): void
    {
        $this->actor();
        $document = $this->document();
        $question = $this->dispatch(new CreateQuestionCommand(CreateQuestionData::new(
            title: 'This plan?',
            context: 'Written today.',
            shows: [[
                'record' => "document:{$document->id}",
                'name' => 'Plan',
            ]],
        )));

        $this->dispatch(new UpdateDocumentCommand(
            $document->id,
            UpdateDocumentData::new(body: 'We delete the old site.'),
            isNewRevision: true,
        ));

        $shown = QuestionAnswerData::from(Question::query()->findOrFail($question->id))->shows[0];

        $this->assertSame(route('documents.revision', [$document->id, 1]), $shown->href->get());
    }
}
