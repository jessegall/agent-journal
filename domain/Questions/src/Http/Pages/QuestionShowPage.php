<?php

declare(strict_types=1);

namespace Domain\Questions\Http\Pages;

use Domain\Questions\Http\Layouts\QuestionsPageLayout;
use Illuminate\Http\Request;

/**
 * One question beside the list. Opening it changes nothing.
 */
final class QuestionShowPage extends QuestionsPageLayout
{
    protected function selectedKey(Request $request): string|null
    {
        return $this->questionId($request);
    }

    protected function props(Request $request): array
    {
        $question = $this->questions->findOrFail($this->questionId($request));

        return ['target' => $question->asResource()];
    }

    /**
     * The id of the question in the address.
     */
    private function questionId(Request $request): string
    {
        return (string) $request->route('question');
    }
}
