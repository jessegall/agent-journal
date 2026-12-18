<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Edits;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Parsing\MatchRemover;
use Override;
use ReflectionMethod;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Removes the journal record numbers (a doc, task, message, report, plan or owner number) from the brackets of the
 * project's Markdown instructions, and a bracket that held nothing else; a mention outside brackets is left to
 * reword by hand.
 */
final class JournalReferenceRemover extends RefactorTool
{
    /**
     * The folders.
     */
    private const array FOLDERS = [
        '.ai/guidelines',
        'resources/skills',
        'domain',
    ];

    /**
     * The bracket.
     */
    private const string BRACKET = '/[ \t]*\n?[ \t]*\(([^()]*)\)/';

    /**
     * The reference.
     */
    private const string REFERENCE = '/\b(?:user|owner)\s+\d{4,}(?:,\s*\d{4,})*|\b(?:journal\s+)?(?:rules?|messages?|tasks?|docs?|documents?|reports?|plans?|phases?|questions?|memor(?:y|ies)|decisions?)\s+\d+(?:(?:,\s*|\s+and\s+)\d+)*/i';

    /**
     * The example.
     */
    private const string EXAMPLE = '/such as|for example|e\.g\./i';

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->removeReferences(...),
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function removeReferences(CodebaseTree $tree): void
    {
        foreach (self::FOLDERS as $folder) {
            foreach ($tree->textFilesUnder(base_path($folder), ['*.md']) as $file) {
                $written = $file->committedCode();
                $cleaned = self::withoutReferences($written);

                if ($cleaned !== $written) {
                    $file->rewriteText($cleaned);
                }
            }
        }
    }

    /**
     * The text with the journal references taken out of its brackets.
     */
    private static function withoutReferences(string $text): string
    {
        preg_match_all(self::BRACKET, $text, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        $pieces = [];
        $position = 0;

        foreach ($matches as $match) {
            [$bracket, $start] = $match[0];
            $length = $start - $position;

            $pieces[] = substr($text, $position, $length);

            foreach (self::bracketWithoutReferences($bracket, $match[1][0]) as $kept) {
                $pieces[] = $kept;
            }

            $position = $start + strlen($bracket);
        }

        $pieces[] = substr($text, $position);

        return implode($pieces);
    }

    /**
     * The bracket without its references; none when only references were in it.
     *
     * @param  string  $bracket  the bracket with the space before it
     * @param  string  $inside  what stands between its parentheses
     * @return Option<string>
     */
    private static function bracketWithoutReferences(string $bracket, string $inside): Option
    {
        $trimmed = trim($inside, " \t\n,;");
        $remaining = trim(MatchRemover::remove(self::REFERENCE, $inside), " \t\n,;");

        if (preg_match(self::EXAMPLE, $inside) === 1 || $remaining === $trimmed) {
            return new Some($bracket);
        }

        if (Option::fromValue($remaining)->isEmpty()) {
            return new None();
        }

        $leading = substr($bracket, 0, (int) strpos($bracket, '('));
        $joined = (string) preg_replace('/\s*,\s*(?:,\s*)+/', ', ', $remaining);

        return new Some("{$leading}({$joined})");
    }

    // ----------[ Tests ]----------

    /**
     * A bracket loses its references and goes when nothing else was in it; prose and examples stay.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            public function test_a_bracket_of_only_references_goes(): void
            {
                $text = "- **Profiles** (doc 290) and **Skills** (task 5438, docs 315 and 316): built.\nOne (owner 69347, 69349).";

                $this->assertSame("- **Profiles** and **Skills**: built.\nOne.", self::cleaned($text));
            }

            public function test_a_bracket_keeps_what_is_not_a_reference(): void
            {
                $text = 'Never `actorKey` (owner 72033, `CommandDataIdsValidator`) and (doc 285, with its listener).';

                $this->assertSame('Never `actorKey` (`CommandDataIdsValidator`) and (with its listener).', self::cleaned($text));
            }

            public function test_a_bracket_over_two_lines_goes(): void
            {
                $this->assertSame('built by the blueprint. Next.', self::cleaned("built by the blueprint\n(journal doc 281). Next."));
            }

            public function test_prose_examples_and_plain_brackets_stay(): void
            {
                $text = 'The way doc 282 is written (for example task 7) and (the Inboxes) stay.';

                $this->assertSame($text, self::cleaned($text));
            }

            private static function cleaned(string $text): string
            {
                return new ReflectionMethod(JournalReferenceRemover::class, 'withoutReferences')->invoke(null, $text);
            }
        };
    }
}
