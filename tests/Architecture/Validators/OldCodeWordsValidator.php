<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use PhpParser\Node;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Version 6 is the new version: no name holds a word that marks code as old, and no comment calls code old or kept
 * until a cutover. Only another program's own words for its older protocol stay, in the files listed with their reason.
 * Each fault is "line<TAB>path".
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class OldCodeWordsValidator extends ArchitectureValidator
{
    private const string NAME_START = '(?<![a-zA-Z0-9_\x80-\xff])';

    private const string NAME_END = '(?![a-zA-Z0-9_\x80-\xff])';

    private const string OLD_NAME = '~'.self::NAME_START
        .'(?:(?:Legacy|Old|Deprecated|legacy|deprecated)[A-Z_]'
        .'|(?:TerminalHandling|OpenJournalTerminal(?:Command|Handler)?)'.self::NAME_END.')'
        .'|[a-z](?:Legacy|Deprecated)(?:[A-Z_]|'.self::NAME_END.')~';

    private const string OLD_COMMENT = '/\b(?:legacy|deprecated|the old (?:parser|code|way|version)'
        .'|kept for now|until the cutover|stays until a cutover)\b/i';

    /**
     * Files that name another program's older protocol in its own words, each with the program it describes.
     */
    private const array OTHER_PROGRAMS = [
        'app/Mcp/Support/Frame.php' => 'an MCP client that still sends the initialize of an earlier MCP protocol',
        'app/Agents/Drivers/Codex/CodexSkills.php' => "Codex's own earlier skills folder",
        'app/Shell/Rules/BuiltIn/PackageShellRuleSet.php' => "npm's --legacy-peer-deps flag",
    ];

    public function key(): string
    {
        return 'old-code-words:1';
    }

    public function collect(ParsedFile $file): array
    {
        $relative = substr($file->path, strlen(base_path()) + 1);

        if (array_key_exists($relative, self::OTHER_PROGRAMS)) {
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

    public function message(): string
    {
        return 'Rename each name and reword each comment that marks code as old; remove what is replaced.';
    }

    /**
     * The lines where the node's own name or its comments mark code as old.
     *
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
}
