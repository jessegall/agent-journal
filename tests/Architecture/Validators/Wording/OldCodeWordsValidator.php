<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Override;
use PhpParser\Node;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Version 6 is the new version: no name holds a word that marks code as old, and no comment calls code old or kept
 * until a cutover. Only another program's own words for its older protocol stay, in the files listed with their reason.
 * Each fault is "line<TAB>path".
 *
 * @extends CodeValidator<string>
 */
final readonly class OldCodeWordsValidator extends CodeValidator
{
    /**
     * The name start.
     */
    private const string NAME_START = '(?<![a-zA-Z0-9_\x80-\xff])';

    /**
     * The name end.
     */
    private const string NAME_END = '(?![a-zA-Z0-9_\x80-\xff])';

    /**
     * The old name.
     */
    private const string OLD_NAME = '~'.self::NAME_START
        .'(?:(?:Legacy|Old|Deprecated|legacy|deprecated)[A-Z_]'
        .'|(?:TerminalHandling|OpenJournalTerminal(?:Command|Handler)?)'.self::NAME_END.')'
        .'|[a-z](?:Legacy|Deprecated)(?:[A-Z_]|'.self::NAME_END.')~';

    /**
     * The old comment.
     */
    private const string OLD_COMMENT = '/(?<!@)\b(?:legacy|deprecated|the old (?:parser|code|way|version)'
        .'|kept for now|until the cutover|stays until a cutover)\b/i';

    /**
     * Files that name another program's older protocol in its own words, each with the program it describes.
     */
    private const array DIFFERENT_PROGRAMS = [
        'app/Mcp/Support/Frame.php' => 'an MCP client that still sends the initialize of an earlier MCP protocol',
        'app/Agents/Drivers/Codex/CodexSkills.php' => "Codex's own earlier skills folder",
        'app/Deprecated/Shell/Rules/BuiltIn/PackageShellRuleSet.php' => "npm's --legacy-peer-deps flag",
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'old-code-words:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $relative = substr($file->path, strlen(base_path()) + 1);

        if (array_key_exists($relative, self::DIFFERENT_PROGRAMS)) {
            return [];
        }

        $lines = [];

        foreach (NodeIndex::find($file->writtenStatements, fn (Node $node) => true) as $node) {
            foreach (self::oldLinesOf($node) as $line) {
                $lines[$line] = $line."\t".$relative;
            }
        }

        ksort($lines);

        return array_values($lines);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Rename each name and reword each comment that marks code as old; remove what is replaced.';
    }

    /**
     * The lines where the node's own name or its comments mark code as old.
     *
     * @param  Node  $node
     * @return list<int>
     */
    private static function oldLinesOf(Node $node): array
    {
        $lines = [];

        foreach ($node->getComments() as $comment) {
            if (self::regexMatch(self::OLD_COMMENT, $comment->getText()) === 1) {
                $lines[] = $comment->getStartLine();
            }
        }

        $words = match (true) {
            $node instanceof Identifier => [$node->name],
            $node instanceof Name => count($node->getParts()) === 1 ? $node->getParts() : [],
            default => [],
        };

        foreach ($words as $word) {
            if (self::regexMatch(self::OLD_NAME, $word) === 1) {
                $lines[] = $node->getStartLine();
            }
        }

        return $lines;
    }

    // ----------[ Tests ]----------

    /**
     * Version 6 is the new version: no name holds the words this test lists, and no comment calls code old or kept until a
     * cutover. Only another program's own words for its older protocol stay, in the files listed with their reason.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            public function test_no_name_or_comment_marks_code_as_old(): void
            {
                $found = CodeValidatorRegistry::findingsOf(OldCodeWordsValidator::class);

                $this->assertNoResults($found);
            }

            public function test_an_old_name_and_an_old_comment_are_found(): void
            {
                $source = "<?php\n// The old parser's answer, kept for now.\nfinal class LegacyCard {}\nfunction fresh(): void {}\n";

                $this->assertSame([2, 3], self::oldMarksIn($source));
            }

            public function test_old_words_in_a_string_are_ignored(): void
            {
                $source = '<?php $message = "LegacyCard uses the old parser";';

                $this->assertSame([], self::oldMarksIn($source));
            }

            /**
             * The lines where a declared name or a comment marks code as old.
             *
             * @param  string  $source
             * @return list<int>
             */
            private static function oldMarksIn(string $source): array
            {
                $file = ParsedFile::fromCode(base_path('snippet.php'), $source);
                $faults = new OldCodeWordsValidator()->collect($file);

                return array_map(fn (string $fault) => (int) explode("\t", $fault)[0], $faults);
            }
        };
    }
}
