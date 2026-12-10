<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipes;

use App\Agents\Dtos\AgentText;
use App\Deprecated\Processes\Grammar\Pipelines\ReadWordPipeline;
use App\Deprecated\Processes\Grammar\SimpleCommandDraft;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedWord;
use App\Deprecated\Processes\Support\PipelineAdapter;

/**
 * Reads a word of a simple command through the word pipeline; a word that starts an array assignment turns the
 * whole command into one, and is left at the cursor.
 *
 * @extends PipelineAdapter<SimpleCommandDraft, UnparsedWord>
 *
 * @deprecated
 */
final readonly class AttachWordToSimpleCommand extends PipelineAdapter
{
    protected function definition(): string
    {
        return ReadWordPipeline::class;
    }

    protected function produces(): string
    {
        return UnparsedWord::class;
    }

    protected function into(object $input): UnparsedWord
    {
        $word = $input->toParse->cursor()->word(AgentText::of('core.shell.word_missing'));

        return $input->toParse->word($word, $input->segments->node, ! $input->segments->hasArguments());
    }

    protected function back(object $parsedWord, object $input): SimpleCommandDraft
    {
        if ($parsedWord->isArrayAssignment()) {
            return $input->asArrayAssignment();
        }

        $input->toParse->cursor()->advance();

        return $input->withWord($parsedWord);
    }
}
