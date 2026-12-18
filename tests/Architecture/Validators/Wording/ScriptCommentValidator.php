<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\CommentProse;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A comment of a frontend script or component, a Go file or a shell script that narrates history, narrates the code's
 * steps, holds a forbidden word or runs past three lines of prose; CommentValidator judges the PHP files. Each fault is
 * "line<TAB>kind "word": why".
 *
 * @extends CodeValidator<string>
 */
final readonly class ScriptCommentValidator extends CodeValidator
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
        return 'script-comments:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return [
            '*.ts',
            '*.vue',
            '*.go',
            '*.sh',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        $folders = [
            'app',
            'domain',
            'tests',
            'database',
            'config',
            'routes',
            'bootstrap',
            'resources/js',
            'tools',
        ];

        return array_map(base_path(...), [...$folders, 'scripts', '.docker', 'bin']);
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

        foreach (self::commentsOf($file) as [$line, $prose]) {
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
     * @param  ParsedFile  $file
     * @return list<array{int, list<string>}> each comment's first line and its prose
     */
    private static function commentsOf(ParsedFile $file): array
    {
        if (str_ends_with($file->path, '.sh')) {
            return CommentProse::markedComments($file->code, '#', false);
        }

        return CommentProse::markedComments($file->code, '//', true);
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
                        'a script comment telling history and one of four lines of prose fail, a plain comment passes',
                        [
                            'tests/Fixtures/ScriptCommentValidator/sample.ts',
                        ],
                        [
                            "tests/Fixtures/ScriptCommentValidator/sample.ts:1\thistory \"previously\": a comment says what the code is, not what it was",
                            "tests/Fixtures/ScriptCommentValidator/sample.ts:7\tlong: 4 lines of prose, at most 3: say less, or move it to a document",
                        ],
                    ),
                ];
            }
        };
    }
}
