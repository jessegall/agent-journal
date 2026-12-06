<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Support\ScanCache\DomainFileReader;

/**
 * Version 6 is the new version: no name holds the words this test lists, and no comment calls code old or kept until a
 * cutover. Only another program's own words for its older protocol stay, in the files listed with their reason.
 */
final class OldCodeWordsTest extends TestCase
{
    private const string NAME_START = '(?<![a-zA-Z0-9_\x80-\xff])';

    private const string NAME_END = '(?![a-zA-Z0-9_\x80-\xff])';

    private const string OLD_NAME = '~'.self::NAME_START.'(?:(?:Legacy|Old|Deprecated|legacy|deprecated)[A-Z_]|(?:TerminalHandling|OpenJournalTerminal(?:Command|Handler)?)'.self::NAME_END.')|[a-z](?:Legacy|Deprecated)(?:[A-Z_]|'.self::NAME_END.')~';

    private const string OLD_COMMENT = '/\b(?:legacy|deprecated|the old (?:parser|code|way|version)|kept for now|until the cutover|stays until a cutover)\b/i';

    /**
     * Files that name another program's older protocol in its own words, each with the program it describes.
     */
    private const array OTHER_PROGRAMS = [
        'app/Mcp/Support/Frame.php' => 'an MCP client that still sends the initialize of an earlier MCP protocol',
        'app/Agents/Drivers/Codex/CodexSkills.php' => "Codex's own earlier skills folder",
        'app/Shell/Rules/BuiltIn/PackageShellRuleSet.php' => "npm's --legacy-peer-deps flag",
    ];

    public function test_no_name_or_comment_marks_code_as_old(): void
    {
        $found = [];

        $root = base_path().'/';

        foreach (DomainFileReader::in([app_path(), ...DomainFileReader::domainCode()]) as $file) {
            $relative = substr($file, strlen($root));

            if (! array_key_exists($relative, self::OTHER_PROGRAMS)) {
                array_push($found, ...array_map(
                    fn (int $line) => "{$relative}:{$line}",
                    self::oldMarksIn((string) file_get_contents($file)),
                ));
            }
        }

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
     * @return list<int>
     */
    private static function oldMarksIn(string $source): array
    {
        if (preg_match(self::OLD_NAME, $source) === 0 && preg_match(self::OLD_COMMENT, $source) === 0) {
            return [];
        }

        $lines = [];

        foreach (token_get_all($source) as $token) {
            if (! is_array($token)) {
                continue;
            }

            $isOldName = $token[0] === T_STRING && preg_match(self::OLD_NAME, $token[1]) === 1;
            $isOldComment = in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)
                && preg_match(self::OLD_COMMENT, $token[1]) === 1;

            if ($isOldName || $isOldComment) {
                $lines[] = $token[2];
            }
        }

        return array_values(array_unique($lines));
    }
}
