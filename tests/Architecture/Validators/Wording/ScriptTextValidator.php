<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use App\Engine\Parsing\MatchRemover;
use Illuminate\Support\Str;
use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The installer's and the terminal's scripts and jq programs write no text a user reads: every sentence stands in a
 * language file and a script looks it up by its key. A quoted text of three words or more, most of it words, is such a
 * sentence. Each fault is "<path>:<line>".
 *
 * @extends CodeValidator<string>
 */
final readonly class ScriptTextValidator extends CodeValidator
{
    /**
     * The fewest words a quoted text has to hold to be a sentence.
     */
    private const int SENTENCE_MIN_WORDS = 3;

    /**
     * The smallest share of a quoted text's tokens that are words, for it to be a sentence and not code.
     */
    private const float SENTENCE_MIN_WORD_SHARE = 0.6;

    /**
     * The start of a statement for the database, which no user reads.
     */
    private const string DATABASE_STATEMENT = '/^(?:ALTER|CREATE|DROP|GRANT|DO) +[A-Z]+ |^(?:SELECT|INSERT INTO|DELETE FROM|UPDATE) /';

    /**
     * The words of a comment that lets the line under it write its own text: one that runs before any of the journal's
     * files, the texts among them, are on the machine, or one in the log of a container.
     */
    private const array OWN_TEXT_MARKS = [
        "before the journal's files are on this machine",
        'in the log of the container',
    ];

    /**
     * What no user is shown: the words a grep looks for, and why a jq program refuses a screen it was given.
     */
    private const string UNSHOWN = '/\bgrep [^|;&]*|\brefuse\("[^"]*"\)/';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'script-texts:5';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return ['*.sh', '*.jq'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('install.sh'),
            base_path('installer'),
            base_path('resources/terminal'),
            base_path('domain/Projects/resources/terminal'),
            base_path('domain/Terminals/resources/terminal'),
            base_path('scripts'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = substr($file->path, strlen(base_path()) + 1);
        $faults = [];
        $previous = '';

        foreach (explode("\n", $file->code) as $index => $line) {
            $hasSentence = self::holdsSentence($line) && ! Str::contains($previous, self::OWN_TEXT_MARKS);
            $previous = $line;

            if ($hasSentence) {
                $lineNumber = $index + 1;

                $faults[] = "{$path}:{$lineNumber}";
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
        return 'Give each text a user reads a key in the language file and look it up with print_text; a script writes no sentence itself.';
    }

    /**
     * Whether a line of a script, not a comment, quotes a sentence a user reads.
     */
    private static function holdsSentence(string $line): bool
    {
        if (str_starts_with(ltrim($line), '#')) {
            return false;
        }

        $shown = MatchRemover::remove(self::UNSHOWN, $line);

        foreach (self::quotedTexts($shown) as $text) {
            if (self::isSentence($text)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The texts the line quotes, in single or double quotes.
     *
     * @param  string  $line
     * @return list<string>
     */
    private static function quotedTexts(string $line): array
    {
        $texts = [];
        $quote = '';
        $text = '';
        $length = strlen($line);

        for ($at = 0; $at < $length; $at++) {
            $character = $line[$at];

            if ($quote === '' && ($character === '"' || $character === "'")) {
                $quote = $character;
                $text = '';
            } elseif ($quote !== '' && $character === $quote) {
                $texts[] = $text;

                $quote = '';
            } elseif ($quote === '"' && $character === '\\') {
                $at++;
            } elseif ($quote !== '') {
                $text .= $character;
            }
        }

        return $texts;
    }

    /**
     * Whether a quoted text reads as a sentence: enough words, mostly words, and no statement for the database.
     */
    private static function isSentence(string $text): bool
    {
        if (preg_match(self::DATABASE_STATEMENT, trim($text)) === 1) {
            return false;
        }

        $tokens = array_values(array_filter(explode(' ', trim($text)), static fn (string $token): bool => $token !== ''));
        $words = array_filter($tokens, self::isWord(...));
        $wordCount = count($words);

        return $wordCount >= self::SENTENCE_MIN_WORDS && $wordCount >= count($tokens) * self::SENTENCE_MIN_WORD_SHARE;
    }

    /**
     * Whether a token of a text is a word, with the marks that may stand around one left out.
     */
    private static function isWord(string $token): bool
    {
        $bare = trim($token, '.,:;?!()');

        return $bare !== '' && ctype_alpha($bare);
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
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
                $folder = 'tests/Fixtures/ScriptTextValidator';

                return [
                    new FixtureCase(
                        'a script that writes a sentence itself fails',
                        ["{$folder}/bad.sh"],
                        ["{$folder}/bad.sh:5", "{$folder}/bad.sh:9"],
                    ),
                    new FixtureCase(
                        'a script that looks its texts up, with code, statements for the database and comments in quotes, passes',
                        ["{$folder}/good.sh"],
                        [],
                    ),
                    new FixtureCase(
                        'a jq program that writes a sentence itself fails, and one that refuses what it was given passes',
                        ["{$folder}/bad.jq", "{$folder}/good.jq"],
                        ["{$folder}/bad.jq:3"],
                    ),
                ];
            }
        };
    }
}
