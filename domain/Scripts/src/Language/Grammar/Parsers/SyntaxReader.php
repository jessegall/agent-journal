<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Parsers;

use App\Engine\Scripting\Enums\SyntaxPieceType;
use App\Engine\Scripting\ScriptNode;
use App\Engine\Scripting\SyntaxPiece;
use Domain\Scripts\Language\Grammar\Nodes\ArgumentNode;
use Domain\Scripts\Language\Grammar\Nodes\LiteralNode;
use Domain\Scripts\Language\Grammar\Nodes\OperandNode;
use Domain\Scripts\Language\Grammar\ParseCursor;
use Domain\Scripts\Language\Lexing\ScriptTokenType;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Reads the pieces that follow a word of the script language into the values of its node, each under its name.
 */
final readonly class SyntaxReader
{
    /**
     * The key of the text that says = and a value belong here.
     */
    private const string ASSIGNED_VALUE_REASON = 'scripts.language.grammar.parsers.syntax_reader.takes_assigned_value';

    /**
     * The key of the text that says IN and a list belong here.
     */
    private const string LIST_REASON = 'scripts.language.grammar.parsers.syntax_reader.takes_list';

    private const int TEXT_LIMIT = 4096;

    /**
     * The values of the pieces at the cursor, in their order.
     *
     * @param  list<SyntaxPiece>  $pieces
     * @param  ParseCursor  $cursor
     * @return array<string, mixed>
     */
    public function read(array $pieces, ParseCursor $cursor): array
    {
        $values = [];

        foreach ($pieces as $piece) {
            $values = [
                ...$values,
                ...$this->valuesOf($piece, $cursor),
            ];
        }

        return $values;
    }

    /**
     * The values one piece fills.
     *
     * @param  SyntaxPiece  $piece
     * @param  ParseCursor  $cursor
     * @return array<string, mixed>
     */
    private function valuesOf(SyntaxPiece $piece, ParseCursor $cursor): array
    {
        return match ($piece->type) {
            SyntaxPieceType::Text => [
                $piece->name => $this->text($cursor),
            ],
            SyntaxPieceType::Value => [
                $piece->name => $this->value($cursor),
            ],
            SyntaxPieceType::Condition => $this->condition($piece, $cursor),
            SyntaxPieceType::Name => [
                $piece->name => $this->name($cursor, __('scripts.language.grammar.parsers.syntax_reader.takes_name')),
            ],
            SyntaxPieceType::Arguments => [
                $piece->name => $this->arguments($cursor),
            ],
            SyntaxPieceType::Else => [
                $piece->name => $this->otherwise($cursor),
            ],
            SyntaxPieceType::NewName => [
                $piece->name => $this->newName($cursor),
            ],
            SyntaxPieceType::AssignedValue => [
                $piece->name => $this->valueAfter($cursor, '=', self::ASSIGNED_VALUE_REASON),
            ],
            SyntaxPieceType::Choice => [
                $piece->name => $this->choice($piece, $cursor),
            ],
            SyntaxPieceType::Alias => [
                $piece->name => $this->alias($cursor),
            ],
            SyntaxPieceType::List => [
                $piece->name => $this->valueAfter($cursor, 'IN', self::LIST_REASON),
            ],
        };
    }

    /**
     * The one quoted text at the cursor, alone on the rest of its line and at most the limit long.
     */
    private function text(ParseCursor $cursor): string
    {
        $reason = __('scripts.language.grammar.parsers.syntax_reader.takes_text');

        if (! $cursor->isAtType(ScriptTokenType::Text)) {
            $cursor->refuse($reason);
        }

        $position = $cursor->here();
        $token = $cursor->next();

        $cursor->expectLineEnd($reason);

        if (! $token->isValue()) {
            $cursor->refuse($reason);
        }

        $text = (string) LiteralNode::of($token, $position)->value;
        $isTooLong = mb_strlen($text) > self::TEXT_LIMIT;

        if ($isTooLong) {
            $cursor->refuse(__('scripts.language.grammar.parsers.syntax_reader.text_too_long'));
        }

        return $text;
    }

    /**
     * The one value at the cursor, alone on the rest of its line.
     */
    private function value(ParseCursor $cursor): OperandNode
    {
        $value = $cursor->operand();

        $cursor->expectLineEnd(__('scripts.language.grammar.parsers.syntax_reader.takes_value'));

        return $value;
    }

    /**
     * The condition at the cursor under the piece's name, and as written under the name with Text after it.
     *
     * @param  SyntaxPiece  $piece
     * @param  ParseCursor  $cursor
     * @return array<string, mixed>
     */
    private function condition(SyntaxPiece $piece, ParseCursor $cursor): array
    {
        $text = $cursor->restOfLine();

        return [
            $piece->name => $cursor->condition(),
            "{$piece->name}Text" => $text,
        ];
    }

    /**
     * The named values in parentheses, with a comma after each but the last, alone on the rest of the line.
     *
     * @param  ParseCursor  $cursor
     * @return list<ArgumentNode>
     */
    private function arguments(ParseCursor $cursor): array
    {
        if (! $cursor->isAt('(')) {
            return $this->singleValue($cursor);
        }

        $reason = __('scripts.language.grammar.parsers.syntax_reader.takes_arguments');
        $arguments = [];

        $cursor->expect('(', $reason);

        $cursor->skipLineBreaks();

        while (! $cursor->isAt(')')) {
            $arguments[] = $this->argument($cursor);

            $cursor->skipLineBreaks();

            if (! $cursor->accept(',')) {
                break;
            }

            $cursor->skipLineBreaks();
        }

        $cursor->expect(')', $reason);
        $cursor->expectLineEnd($reason);

        return $arguments;
    }

    /**
     * The one value a line takes without parentheses or a name, alone on the rest of the line.
     *
     * @param  ParseCursor  $cursor
     * @return list<ArgumentNode>
     */
    private function singleValue(ParseCursor $cursor): array
    {
        $position = $cursor->here();

        return [
            ArgumentNode::of('', $this->value($cursor), $position),
        ];
    }

    /**
     * The value at the cursor with the name before it.
     */
    private function argument(ParseCursor $cursor): ArgumentNode
    {
        $position = $cursor->here();
        $name = $this->name($cursor, __('scripts.language.grammar.parsers.syntax_reader.takes_named_value'));

        $cursor->expect(':', __('scripts.language.grammar.parsers.syntax_reader.takes_named_value'));

        return ArgumentNode::of($name, $cursor->operand(), $position);
    }

    /**
     * The statements after an ELSE; none without one.
     *
     * @param  ParseCursor  $cursor
     * @return list<ScriptNode>
     */
    private function otherwise(ParseCursor $cursor): array
    {
        if (! $cursor->accept('ELSE')) {
            return [];
        }

        $cursor->takeRestOfLine();

        return $cursor->statements();
    }

    /**
     * The name at the cursor, refusing anything else for the reason.
     */
    private function name(ParseCursor $cursor, string $reason): string
    {
        if (! $cursor->isAtType(ScriptTokenType::Name)) {
            $cursor->refuse($reason);
        }

        return $cursor->next()->text;
    }

    /**
     * A name the line gives a value, which is one word without a dot.
     */
    private function newName(ParseCursor $cursor): string
    {
        $reason = __('scripts.language.grammar.parsers.syntax_reader.takes_new_name');
        $name = $this->name($cursor, $reason);

        if (str_contains($name, '.')) {
            $cursor->refuse($reason);
        }

        return $name;
    }

    /**
     * The value after the word that opens it, such as = or IN, refused with the text of the key when the word is not
     * there.
     */
    private function valueAfter(ParseCursor $cursor, string $word, string $reasonKey): OperandNode
    {
        $cursor->expect($word, __($reasonKey));

        return $this->value($cursor);
    }

    /**
     * The name after AS; none when the line has no AS.
     *
     * @param  ParseCursor  $cursor
     * @return Option<string>
     */
    private function alias(ParseCursor $cursor): Option
    {
        if (! $cursor->accept('AS')) {
            return None::create();
        }

        return new Some($this->newName($cursor));
    }

    /**
     * The choice of the piece whose words stand at the cursor; refused when none does.
     */
    private function choice(SyntaxPiece $piece, ParseCursor $cursor): string
    {
        $chosen = array_find($piece->choices, $cursor->isAtWords(...));

        if ($chosen === null) {
            $cursor->refuse(__('scripts.language.grammar.parsers.syntax_reader.takes_choice', ['choices' => implode(', ', $piece->choices)]));
        }

        $cursor->expectWords($chosen);

        return $chosen;
    }
}
