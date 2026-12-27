<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Language;

use App\Engine\Data\JournalData;
use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Contracts\ScriptKeyword;
use Domain\Scripts\Data\CompiledScriptData;
use Domain\Scripts\Enums\SyntaxPieceType;
use Domain\Scripts\Language\Grammar\ScriptParser;
use Domain\Scripts\Language\ScriptNode;
use Domain\Scripts\Language\ScriptRegistry;
use Domain\Scripts\Language\SyntaxPiece;
use Domain\Scripts\Nodes\IfNode;
use Domain\Scripts\Tests\Fixtures\EchoWordsDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CompiledScriptData::class)]
final class CompiledScriptDataTest extends EngineTestCase
{
    /**
     * A sample of what each piece of a keyword's line takes, written as a script writes it.
     *
     * @var array<string, string>
     */
    private const array PIECE_SAMPLES = [
        SyntaxPieceType::Text->value => '"text"',
        SyntaxPieceType::Value->value => 'hook.command',
        SyntaxPieceType::Condition->value => 'NOT (hook.command IS "a" OR hook.command IS EMPTY) AND hook.command IS ONE OF ("a", 2)',
        SyntaxPieceType::Name->value => 'Journal.Inboxes.Commands.CreateMessage',
        SyntaxPieceType::Arguments->value => '(inboxId: hook.command, body: "text")',
        SyntaxPieceType::NewName->value => 'item',
        SyntaxPieceType::AssignedValue->value => '= hook.command',
        SyntaxPieceType::List->value => 'IN hook.files',
    ];

    public function test_every_statement_a_keyword_makes_is_read_back_as_it_was_stored(): void
    {
        $keywords = $this->domain(ScriptRegistry::class)->keywords();

        $inBlocks = array_filter(
            $keywords,
            static fn (ScriptKeyword $keyword): bool => ! $keyword->syntax()->isTopLevel,
        );

        $this->assertNotEmpty($inBlocks);

        foreach ($inBlocks as $keyword) {
            $parsed = ScriptParser::parse($this->sampleScriptOf($keyword));
            $statement = $parsed->handlers[0]->statements[0];
            $stored = $this->storedOf($statement);
            $readBack = ScriptNode::from($stored);

            $this->assertSame([], $parsed->mistakes, Keyword::of($keyword)->words);
            $this->assertInstanceOf($statement::class, $readBack);
            $this->assertSame($stored, $this->storedOf($readBack), Keyword::of($keyword)->words);
        }
    }

    public function test_a_script_compiles_to_its_blocks_and_the_words_it_uses(): void
    {
        $source = <<<'SCRIPT'
            GLOBAL SCOPE Journal.Actors.Scope.Agent

            ON Journal.Agents.Hooks.StopRequested AS hook
              IF hook.closingWords IS "done"
                SEND "This is your third stop. Write a handover."
              END
            END
            SCRIPT;

        $compiled = CompiledScriptData::ofSource($source);
        $stored = $this->storedOf($compiled);
        $statement = $stored['blocks'][0]['children'][0];

        $this->assertSame('Journal.Actors.Scope.Agent', $stored['blocks'][0]['scope']);
        $this->assertSame('Journal.Agents.Hooks.StopRequested', $stored['blocks'][0]['trigger']);
        $this->assertSame(3, $stored['blocks'][0]['line']);
        $this->assertSame('IF', $statement['type']);
        $this->assertSame('IS', $statement['condition']['type']);
        $this->assertSame(['hook', 'closingWords'], $statement['condition']['left']['path']);
        $this->assertSame('done', $statement['condition']['right']['value']);
        $this->assertSame('SEND', $statement['children'][0]['type']);
        $this->assertSame(5, $statement['children'][0]['line']);

        $this->assertSame([
            'Journal.Actors.Scope.Agent',
            'Journal.Agents.Hooks.StopRequested',
            'IF',
            'IS',
            'SEND',
        ], $stored['uses']);

        $this->assertInstanceOf(IfNode::class, CompiledScriptData::from($stored)->blocks[0]->children[0]);
    }

    public function test_a_command_is_named_in_full_in_the_words_it_uses(): void
    {
        $source = <<<'SCRIPT'
            USE Journal.Inboxes.Commands
            GLOBAL SCOPE Journal.Actors.Scope.Agent

            ON Journal.Agents.Hooks.StopRequested AS hook
              DISPATCH CreateMessage(inboxId: "chat", body: "Stopped.")
            END
            SCRIPT;

        $this->assertContains('Journal.Inboxes.Commands.CreateMessage', CompiledScriptData::ofSource($source)->uses);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [EchoWordsDomain::class];
    }

    /**
     * The value as its JSON column holds it.
     *
     * @param  JournalData  $value
     * @return array<string, mixed>
     */
    private function storedOf(JournalData $value): array
    {
        return json_decode((string) json_encode($value->toArray()), true);
    }

    /**
     * A script whose one handler holds the keyword with a sample of each piece of its line, and of its block.
     */
    private function sampleScriptOf(ScriptKeyword $keyword): string
    {
        $syntax = $keyword->syntax();
        $line = Keyword::of($keyword)->words;

        foreach ($syntax->piecesOnLine() as $piece) {
            $line .= $this->separatorBefore($piece).$this->sampleOf($piece);
        }

        if (! $syntax->isBlock) {
            return "ON Journal.Agents.Hooks.ToolRequested AS hook\n  {$line}\nEND\n";
        }

        $otherwise = $syntax->piecesAfterBlock() === [] ? '' : "  ELSE\n    SEND \"otherwise\"\n";

        return "ON Journal.Agents.Hooks.ToolRequested AS hook\n  {$line}\n    SEND \"inside\"\n{$otherwise}  END\nEND\n";
    }

    /**
     * A sample of what the piece takes: its first choice for a choice.
     */
    private function sampleOf(SyntaxPiece $piece): string
    {
        return $piece->choices[0] ?? self::PIECE_SAMPLES[$piece->type->value];
    }

    /**
     * What stands between the words before a piece and its sample: nothing before the parentheses of arguments.
     */
    private function separatorBefore(SyntaxPiece $piece): string
    {
        if ($piece->type->is(SyntaxPieceType::Arguments)) {
            return '';
        }

        return ' ';
    }
}
