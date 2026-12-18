<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Override;
use PhpParser\Node;
use PhpParser\NodeFinder;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Doc comments in plain English: a description holds none of the words that make code sound alive, and says what the
 * code does in at most two sentences, never retelling its steps.
 *
 * @extends CodeValidator<array{path: string, line: int, fault: string}>
 */
final readonly class DocumentCommentWordsValidator extends CodeValidator
{
    /**
     * The folders whose doc comments are judged: the live code and this rule's fixtures.
     */
    private const array JUDGED_FOLDERS = [
        'app/',
        'domain/',
        'tests/Engine/',
        'tests/Fixtures/DocCommentWords/',
    ];

    /**
     * Words that make code sound alive; each has a plain word for what the code does.
     */
    private const array METAPHOR_WORDS = [
        'hear',
        'hears',
        'heard',
        'hearing',
        'tell',
        'tells',
        'told',
        'wake',
        'wakes',
        'woken',
        'knows',
        'whisper',
        'whispers',
        'speaks',
        'ask',
        'asks',
        'asked',
        'owns',
    ];

    /**
     * Phrases that make code sound alive, read across words.
     */
    private const array METAPHOR_PHRASES = [
        'keeps watch',
    ];

    /**
     * The most sentences.
     */
    private const int MOST_SENTENCES = 2;

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'doc-comment-words:3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $relative = ltrim(substr($file->path, strlen(base_path())), '/');

        if (! array_any(self::JUDGED_FOLDERS, str_starts_with($relative, ?))) {
            return [];
        }

        // What a tool writes keeps the words of the names it is made from.
        if (str_contains($file->code, '#[Generated(')) {
            return [];
        }

        $facts = [];

        foreach (new NodeFinder()->find($file->statements, self::hasDocumentComment(...)) as $node) {
            $description = self::descriptionOf((string) $node->getDocComment()?->getText());

            foreach (self::faultsOf($description) as $fault) {
                $facts[] = [
                    'path' => $relative,
                    'line' => $node->getStartLine(),
                    'fault' => $fault,
                ];
            }
        }

        return $facts;
    }

    /**
     * Each doc comment that breaks the rule, at its line.
     *
     * @param  array<string, list<array{path: string, line: int, fault: string}>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $findings = [];

        foreach (array_merge([], ...array_values($facts)) as $fact) {
            $findings[] = "{$fact['path']}:{$fact['line']}\t{$fact['fault']}";
        }

        sort($findings);

        return $findings;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A doc comment says in plain English what the code does or gives back, in one or two sentences: no words '
            .'that make code sound alive, no retelling of its steps (.ai/guidelines/doc-comments.md).';
    }

    /**
     * Whether the node carries a doc comment.
     */
    private static function hasDocumentComment(Node $node): bool
    {
        return $node->getDocComment() !== null;
    }

    /**
     * The doc comment's text before its first tag, as one line.
     */
    private static function descriptionOf(string $comment): string
    {
        $lines = preg_split('/\R/', $comment) ?: [];
        $text = [];

        foreach ($lines as $line) {
            $content = trim(preg_replace('#^\s*(/\*\*|\*/|\*)#', '', $line) ?? '');

            if (str_starts_with($content, '@')) {
                break;
            }

            $text[] = $content;
        }

        return trim(implode(' ', $text), ' */');
    }

    /**
     * What the description breaks: each metaphor word it uses, and a length past two sentences.
     *
     * @param  string  $description
     * @return list<string>
     */
    private static function faultsOf(string $description): array
    {
        $faults = [];
        $words = preg_split('/[^a-z]+/', strtolower($description)) ?: [];

        foreach (array_intersect(self::METAPHOR_WORDS, $words) as $word) {
            $faults[] = "uses \"{$word}\"";
        }

        $sentence = implode(' ', array_filter($words));

        foreach (self::METAPHOR_PHRASES as $phrase) {
            if (str_contains($sentence, $phrase)) {
                $faults[] = "uses \"{$phrase}\"";
            }
        }

        $sentences = preg_match_all('/[.!?](\s|$)/', $description);

        if ($sentences > self::MOST_SENTENCES) {
            $faults[] = "{$sentences} sentences";
        }

        return $faults;
    }

    // ----------[ Tests ]----------

    /**
     * A comment with a metaphor word or past two sentences is found; a plain one with its tags is not.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a metaphor word and a long description are found, a plain one is not',
                        [
                            'tests/Fixtures/DocCommentWords',
                        ],
                        [
                            "tests/Fixtures/DocCommentWords/Shelf.php:15\tuses \"hears\"",
                            "tests/Fixtures/DocCommentWords/Shelf.php:15\tuses \"tells\"",
                            "tests/Fixtures/DocCommentWords/Shelf.php:20\t4 sentences",
                            "tests/Fixtures/DocCommentWords/Shelf.php:38\tuses \"asks\"",
                            "tests/Fixtures/DocCommentWords/Shelf.php:43\tuses \"keeps watch\"",
                        ],
                    ),
                ];
            }
        };
    }
}
