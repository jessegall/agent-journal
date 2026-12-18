<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Override;
use PhpParser\Comment;
use PhpParser\Node;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\CommentProse;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A comment of a PHP file that narrates history, narrates the code's steps, holds a forbidden word or runs past three lines
 * of prose. The words come from tools/refactoring/naming; the comments of the other languages are judged by
 * ScriptCommentValidator. Each fault is "path:line<TAB>kind "word": why".
 *
 * @extends CodeValidator<string>
 */
final readonly class CommentValidator extends CodeValidator
{
    /**
     * The words.
     */
    private const string WORDS = 'tools/refactoring/naming';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'comments:3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return array_map(base_path(...), [
            'app',
            'domain',
            'tests',
            'database',
            'config',
            'routes',
            'bootstrap',
            'tools',
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Support/CommentProse.php'),
            base_path(self::WORDS.'/comment-words.txt'),
            base_path(self::WORDS.'/forbidden-words.txt'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = substr($file->path, strlen(base_path()) + 1);

        if (! CommentProse::isChecked($path)) {
            return [];
        }

        $rules = CommentProse::rulesFrom(
            ParsedFile::textOf(base_path(self::WORDS.'/comment-words.txt')),
            ParsedFile::textOf(base_path(self::WORDS.'/forbidden-words.txt')),
        );

        $faults = [];

        foreach (self::commentsOf($file, str_starts_with($path, 'config/')) as [$line, $prose]) {
            foreach (CommentProse::faultsOf($path, $prose, $rules) as $fault) {
                $faults[] = "{$path}:{$line}\t{$fault}";
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Rewrite each comment to say what its code is for, in the present tense and in at most three lines.';
    }

    /**
     * Each comment of the file with the line it starts on and its prose: consecutive // lines are one comment; a
     * config file's block comments document its settings as the packages ship them and are kept as written.
     *
     * @param  ParsedFile  $file
     * @param  bool  $isConfig
     * @return list<array{int, list<string>}>
     */
    private static function commentsOf(ParsedFile $file, bool $isConfig): array
    {
        $comments = [];
        $run = [];
        $runStart = 0;
        $lastLine = 0;

        foreach (self::commentsInOrder($file) as $comment) {
            $line = $comment->getStartLine();
            $isLineComment = str_starts_with($comment->getText(), '//');

            if ($run !== [] && (! $isLineComment || $line !== $lastLine + 1)) {
                $comments[] = [
                    $runStart,
                    CommentProse::prose($run),
                ];

                $run = [];
            }

            if ($isLineComment) {
                $runStart = $run === [] ? $line : $runStart;

                $run[] = trim(substr($comment->getText(), 2));

                $lastLine = $line;
            } elseif (! $isConfig) {
                $comments[] = [
                    $line,
                    CommentProse::prose(CommentProse::blockLines($comment->getText())),
                ];
            }
        }

        if ($run !== []) {
            $comments[] = [
                $runStart,
                CommentProse::prose($run),
            ];
        }

        return $comments;
    }

    /**
     * The comments the tree holds, each once, in the order they stand in the file.
     *
     * @param  ParsedFile  $file
     * @return list<Comment>
     */
    private static function commentsInOrder(ParsedFile $file): array
    {
        $nodes = NodeIndex::find($file->statements, self::hasComments(...));
        $byPosition = [];

        foreach ($nodes as $node) {
            foreach ($node->getComments() as $comment) {
                $byPosition[$comment->getStartFilePos()] = $comment;
            }
        }

        ksort($byPosition);

        return array_values($byPosition);
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function hasComments(Node $node): bool
    {
        return $node->getComments() !== [];
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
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
                        'a comment telling history and one of four lines of prose fail, a plain comment passes',
                        [
                            'tests/Fixtures/CommentValidator/Sample.php',
                        ],
                        [
                            "tests/Fixtures/CommentValidator/Sample.php:7\thistory \"previously\": a comment says what the code is, not what it was",
                            "tests/Fixtures/CommentValidator/Sample.php:12\tlong: 4 lines of prose, at most 3: say less, or move it to a document",
                        ],
                    ),
                ];
            }
        };
    }
}
