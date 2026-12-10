<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Pipes;

use App\Agents\Dtos\AgentText;
use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Http\Dtos\Redirect;
use App\Deprecated\Processes\Dtos\Word;
use App\Deprecated\Processes\Exceptions\ShellGrammarStopped;
use App\Deprecated\Processes\Grammar\Dtos\SourceRange;
use App\Deprecated\Processes\Grammar\RedirectProgress;
use App\Deprecated\Processes\Grammar\Unparsed\UnparsedRedirect;
use App\Deprecated\Shell\Enums\NodeType;
use App\Deprecated\Shell\Enums\RedirectType;
use App\Deprecated\Shell\Enums\TokenType;
use App\Deprecated\Support\Syntax\TokenCursor;

/**
 * A redirect operator with its target word or here-document, and the word whose substitutions are read as children:
 * the target's, the here-document body's, or none for a close.
 *
 * @deprecated
 */
final readonly class ParseRedirectTarget implements Pipe
{
    /**
     * @throws ShellGrammarStopped
     */
    public function handle(UnparsedRedirect $toParse): RedirectProgress
    {
        $cursor = $toParse->cursor();
        $operator = $cursor->current();
        $cursor->advance();
        $type = $operator->redirect ?? RedirectType::Output;
        $operatorRange = $operator->range->shiftedBy($cursor->offset());

        if ($type === RedirectType::Close) {
            return $this->closedDescriptor($toParse, $operator->descriptor, $operatorRange);
        }

        return $this->readTarget($toParse, $type, $operator->descriptor, $operatorRange);
    }

    /**
     * @throws ShellGrammarStopped
     */
    private function target(TokenCursor $cursor, int $start): Word
    {
        $noTarget = AgentText::of('core.shell.redirect_without_target');

        if (! $cursor->is(TokenType::Word)) {
            throw ShellGrammarStopped::invalid($noTarget, $start);
        }

        $target = $cursor->word($noTarget);
        $cursor->advance();

        return $target;
    }

    /**
     * Takes the here-document body that waits for this redirect, as a node whose children are its substitutions.
     *
     * @throws ShellGrammarStopped
     */
    private function hereDocument(UnparsedRedirect $toParse, int $descriptor, SourceRange $range): RedirectProgress
    {
        $cursor = $toParse->cursor();
        $offset = $cursor->offset();
        $noBody = AgentText::of('core.shell.heredoc_without_body');

        $body = $cursor->takeHereDocumentBody()
            ?? throw ShellGrammarStopped::invalid($noBody, $range->start);

        $node = $toParse->draft()->add(NodeType::HereDocument, $body->range->shiftedBy($offset), $toParse->owner);

        $hereDocument = $body->hereDocument
            ?? throw ShellGrammarStopped::invalid($noBody, $range->start);

        $redirect = new Redirect($descriptor, RedirectType::HereDocument, $hereDocument, $range);

        if ($body->word === null) {
            return new RedirectProgress($redirect, $toParse->nothingToRead($range));
        }

        return new RedirectProgress($redirect, $toParse->substitutions($body->word->shiftedBy($offset), $node));
    }

    private function readTarget(
        UnparsedRedirect $toParse,
        RedirectType $type,
        int $descriptor,
        SourceRange $operatorRange,
    ): RedirectProgress {
        $cursor = $toParse->cursor();
        $start = $operatorRange->start;
        $target = $this->target($cursor, $start);
        $range = new SourceRange($start, $target->range->end);

        if ($type === RedirectType::HereDocument) {
            return $this->hereDocument($toParse, $descriptor, $range);
        }

        $redirect = new Redirect($descriptor, $type, $target, $range);

        return new RedirectProgress($redirect, $toParse->substitutions($target, $toParse->owner));
    }

    private function closedDescriptor(UnparsedRedirect $toParse, int $descriptor, SourceRange $operatorRange): RedirectProgress
    {
        $redirect = new Redirect($descriptor, RedirectType::Close, new Word([], $operatorRange), $operatorRange);

        return new RedirectProgress($redirect, $toParse->nothingToRead($operatorRange));
    }
}
