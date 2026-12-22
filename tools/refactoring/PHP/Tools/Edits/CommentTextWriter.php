<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Edits;

use App\Engine\Options\Option;
use Illuminate\Support\Str;
use Override;
use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\CommentText;
use Tools\Refactoring\PHP\Support\Committer;
use Tools\Refactoring\PHP\Support\DocumentationComment;
use Tools\Refactoring\PHP\Support\Exceptions\CommentTextRefused;
use Tools\Refactoring\PHP\Support\Refactorer;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\SourceEdit;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Puts texts written by hand in doc comments, for what MethodDescriptionValidator, CommentValidator and
 * DocumentCommentWordsValidator find. Each line of the list names a file, a place in it and the text:
 *
 *   php tools/refactor comment-texts --list=<file> [--apply]
 *
 *   app/Shelf.php|stocked()|The books that stand on the shelf.
 *   app/Shelf.php|Holds the books|Keeps the books in the order they came.
 *   app/Shelf.php|The size|
 *
 * The place is a method, or the words the present comment begins with. The tags of the comment stay. A line without a
 * text takes the present one away. When a place is not there exactly once, nothing is written and each such line is named.
 */
final class CommentTextWriter extends RefactorTool implements ArgumentReceiver
{
    /**
     * The most characters a line of a comment takes, its indent included.
     */
    private const int WIDTH = 120;

    // ----------[ Steps ]----------

    /**
     * @param  list<CommentText>  $texts
     */
    public function __construct(private readonly array $texts) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        return new self(array_map(CommentText::fromLine(...), $arguments));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->writeTexts(...)];
    }

    /**
     * Writes every text, or none when one of them has no single place.
     *
     * @throws CommentTextRefused
     */
    private function writeTexts(CodebaseTree $tree): void
    {
        $files = [];
        $edits = [];
        $refusals = [];

        foreach ($this->texts as $text) {
            try {
                $file = $tree->fileAt($text->path)->getOrThrow(CommentTextRefused::noFile($text));
                $edit = self::editOf($file, $text);

                if (isset($edits[$text->path][$edit->start])) {
                    throw CommentTextRefused::givenTwice($text);
                }

                $files[$text->path] = $file;
                $edits[$text->path][$edit->start] = $edit;
            } catch (CommentTextRefused $refusal) {
                $refusals[] = $refusal->getMessage();
            }
        }

        if ($refusals !== []) {
            throw CommentTextRefused::all($refusals);
        }

        foreach ($files as $path => $file) {
            krsort($edits[$path]);

            $code = $file->committedCode();

            foreach ($edits[$path] as $edit) {
                $code = $edit->appliedTo($code);
            }

            $file->rewriteText($code);
        }
    }

    /**
     * The change that gives the comment at the text's place its new words.
     *
     * @throws CommentTextRefused
     */
    private static function editOf(TreeFile $file, CommentText $text): SourceEdit
    {
        foreach ($text->method() as $name) {
            $isNamed = static fn (ClassMethod $method): bool => $method->name->toString() === $name;
            $method = self::onlyOne($file->findInstances(ClassMethod::class, $isNamed), $text);
            $comment = $method->getDocComment();

            if ($comment === null) {
                $indent = self::indentAt($file->committedCode(), $method->getStartFilePos());

                return SourceEdit::inserting(
                    $method->getStartFilePos(),
                    implode([...self::written($text->text, [], $indent, false), "\n{$indent}"]),
                );
            }

            return self::replacing($file, $comment, $text);
        }

        $begins = static fn (Doc $comment): bool => str_starts_with(
            Str::squish(DocumentationComment::textOf($comment->getText())),
            Str::squish($text->place),
        );

        $found = array_values(array_filter(self::commentsOf($file), $begins));

        return self::replacing($file, self::onlyOne($found, $text), $text);
    }

    /**
     * The change of a present comment; one left without words and tags goes, with the space up to the code below it.
     */
    private static function replacing(TreeFile $file, Doc $comment, CommentText $text): SourceEdit
    {
        $code = $file->committedCode();
        $start = $comment->getStartFilePos();
        $end = $comment->getEndFilePos() + 1;
        $isOneLine = ! str_contains($comment->getText(), "\n");

        $written = self::written(
            $text->text,
            self::tagLinesOf($comment->getText()),
            self::indentAt($code, $start),
            $isOneLine,
        );

        foreach ($written as $words) {
            return SourceEdit::between($start, $end, $words);
        }

        return SourceEdit::removing($start, $end + strspn($code, " \n", $end));
    }

    /**
     * The whole comment as it stands behind the indent; none when it has no words and no tags.
     *
     * @param  Option<string>  $text
     * @param  list<string>  $tagLines
     * @param  string  $indent
     * @param  bool  $isOneLine  whether it stays on one line when it fits there
     * @return Option<string>
     */
    private static function written(Option $text, array $tagLines, string $indent, bool $isOneLine): Option
    {
        $lines = [];

        foreach ($text as $words) {
            $short = "/** {$words} */";

            if ($isOneLine && $tagLines === [] && strlen($indent.$short) <= self::WIDTH) {
                return Option::fromValue($short);
            }

            $lines = explode("\n", wordwrap($words, self::WIDTH - strlen("{$indent} * ")));
        }

        $separator = $lines === [] || $tagLines === [] ? [] : [''];
        $body = array_map(
            static fn (string $line): string => rtrim("{$indent} * {$line}"),
            [...$lines, ...$separator, ...$tagLines],
        );

        return Option::when($body !== [], static fn (): string => implode("\n", ['/**', ...$body, "{$indent} */"]));
    }

    /**
     * The lines of the comment from its first tag on, without their stars.
     *
     * @param  string  $comment
     * @return list<string>
     */
    private static function tagLinesOf(string $comment): array
    {
        $lines = [];

        foreach (explode("\n", rtrim(substr($comment, 3, -2))) as $line) {
            $bare = ltrim($line);
            $content = str_starts_with($bare, '*') ? substr($bare, 1) : $bare;
            $content = str_starts_with($content, ' ') ? substr($content, 1) : $content;

            if ($lines !== [] || str_starts_with($content, '@')) {
                $lines[] = rtrim($content);
            }
        }

        return $lines;
    }

    /**
     * Every doc comment of the file, each once.
     *
     * @param  TreeFile  $file
     * @return list<Doc>
     */
    private static function commentsOf(TreeFile $file): array
    {
        $comments = [];

        foreach ($file->nodesOf(Node::class) as $node) {
            foreach ($node->getComments() as $comment) {
                if ($comment instanceof Doc) {
                    $comments[$comment->getStartFilePos()] = $comment;
                }
            }
        }

        return array_values($comments);
    }

    /**
     * The one method or comment that was found at the text's place.
     *
     * @template T
     *
     * @param  list<T>  $found
     * @param  CommentText  $text
     * @return T
     *
     * @throws CommentTextRefused
     */
    private static function onlyOne(array $found, CommentText $text): mixed
    {
        if (count($found) !== 1) {
            throw CommentTextRefused::notFoundOnce($text, count($found));
        }

        return $found[0];
    }

    /**
     * The spaces the line of the position begins with.
     */
    private static function indentAt(string $code, int $position): string
    {
        $lineStart = strrpos(substr($code, 0, $position), "\n");
        $start = $lineStart === false ? 0 : $lineStart + 1;

        return str_repeat(' ', strspn($code, ' ', $start));
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * The file the tool is tried on.
             */
            private const string CUPBOARD = 'tests/Fixtures/RefactorTools/CommentTexts/Cupboard.php';

            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'each place gets its text, its tags stay, and a line without a text takes the comment away',
                        CommentTextWriter::fromArguments([
                            self::CUPBOARD.'|Keeps cups that|Keeps the cups of the kitchen, each on the hook it came from, so a cup that was washed goes back to where the cook expects it.',
                            self::CUPBOARD.'|The most cups|The most cups that fit.',
                            self::CUPBOARD.'|The colour|',
                            self::CUPBOARD.'|add()|Hangs the cup on the first free hook.',
                            self::CUPBOARD.'|cups()|The cups that hang now.',
                            self::CUPBOARD.'|isFull()|Whether every hook is taken.',
                            self::CUPBOARD.'|Gives back whether|',
                        ]),
                        [self::CUPBOARD],
                    ),
                ];
            }

            public function test_every_place_that_is_not_there_once_is_named_and_nothing_is_written(): void
            {
                $tool = CommentTextWriter::fromArguments([
                    self::CUPBOARD.'|add()|Hangs the cup.',
                    self::CUPBOARD.'|No such words|A text.',
                    self::CUPBOARD.'|The|A text.',
                ]);

                $tree = new CodebaseTree([base_path(self::CUPBOARD)]);

                try {
                    new Refactorer(app())->run([$tool], $tree, new Committer(false));

                    $this->fail('The run was not refused.');
                } catch (CommentTextRefused $refusal) {
                    $this->assertStringContainsString('"No such words" 0 times', $refusal->getMessage());
                    $this->assertStringContainsString('"The" 2 times', $refusal->getMessage());
                }

                $this->assertSame([], $tree->touchedFiles());
            }

            public function test_two_texts_for_one_comment_are_refused(): void
            {
                $tool = CommentTextWriter::fromArguments([
                    self::CUPBOARD.'|cups()|One text.',
                    self::CUPBOARD.'|cups()|Another text.',
                ]);

                $this->expectException(CommentTextRefused::class);

                new Refactorer(app())->run([$tool], new CodebaseTree([base_path(self::CUPBOARD)]), new Committer(false));
            }

            public function test_a_line_without_a_place_is_refused(): void
            {
                $this->expectException(CommentTextRefused::class);

                CommentTextWriter::fromArguments([self::CUPBOARD.'|The cups.']);
            }
        };
    }
}
