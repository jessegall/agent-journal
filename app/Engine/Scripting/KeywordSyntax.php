<?php

declare(strict_types=1);

namespace App\Engine\Scripting;

use App\Engine\Scripting\Enums\SyntaxPieceType;

/**
 * How a word of the script language is written: the pieces that follow it, whether it opens a block of statements
 * that END closes, and whether it stands only at the top of a script, outside every block. A block's statements fill
 * the node's property children.
 */
final readonly class KeywordSyntax
{
    /**
     * @param  bool  $isBlock
     * @param  bool  $isTopLevel
     * @param  list<SyntaxPiece>  $pieces
     */
    private function __construct(public bool $isBlock, public bool $isTopLevel, public array $pieces) {}

    /**
     * A word that takes one line.
     */
    public static function line(): self
    {
        return new self(false, false, []);
    }

    /**
     * A word that opens a block of statements, closed by END.
     */
    public static function block(): self
    {
        return new self(true, false, []);
    }

    /**
     * A word that takes one line at the top of a script, such as USE.
     */
    public static function topLevelLine(): self
    {
        return new self(false, true, []);
    }

    /**
     * A word that opens a block at the top of a script, such as ON.
     */
    public static function topLevelBlock(): self
    {
        return new self(true, true, []);
    }

    /**
     * Followed by one quoted text.
     */
    public function withText(string $name): self
    {
        return $this->with(new SyntaxPiece(SyntaxPieceType::Text, $name));
    }

    /**
     * Followed by one value: a quoted text, a number or a field.
     */
    public function withValue(string $name): self
    {
        return $this->with(new SyntaxPiece(SyntaxPieceType::Value, $name));
    }

    /**
     * Followed by a condition that takes the rest of the line; the condition as written fills the property of the name
     * with Text after it.
     */
    public function withCondition(string $name): self
    {
        return $this->with(new SyntaxPiece(SyntaxPieceType::Condition, $name));
    }

    /**
     * Followed by a dotted name, such as the name of a command.
     */
    public function withName(string $name): self
    {
        return $this->with(new SyntaxPiece(SyntaxPieceType::Name, $name));
    }

    /**
     * Followed by named values in parentheses, which may take several lines.
     */
    public function withArguments(string $name): self
    {
        return $this->with(new SyntaxPiece(SyntaxPieceType::Arguments, $name));
    }

    /**
     * Its block may hold ELSE, with the statements after it.
     */
    public function withElse(string $name): self
    {
        return $this->with(new SyntaxPiece(SyntaxPieceType::Else, $name));
    }

    /**
     * The syntax that reads a name the keyword gives a value, such as total in VAR total = 0.
     */
    public function withNewName(string $name): self
    {
        return $this->with(new SyntaxPiece(SyntaxPieceType::NewName, $name));
    }

    /**
     * The syntax that reads = and the value after it.
     */
    public function withAssignedValue(string $name): self
    {
        return $this->with(new SyntaxPiece(SyntaxPieceType::AssignedValue, $name));
    }

    /**
     * The syntax that reads one of the choices, such as ACTOR STORE, which fills the node's value of the name.
     *
     * @param  string  $name
     * @param  list<string>  $choices
     * @return self
     */
    public function withChoice(string $name, array $choices): self
    {
        return $this->with(new SyntaxPiece(SyntaxPieceType::Choice, $name, $choices));
    }

    /**
     * The syntax that reads AS and another name for what the line names, when it stands there.
     */
    public function withAlias(string $name): self
    {
        return $this->with(new SyntaxPiece(SyntaxPieceType::Alias, $name));
    }

    /**
     * The syntax that reads IN and the list after it.
     */
    public function withList(string $name): self
    {
        return $this->with(new SyntaxPiece(SyntaxPieceType::List, $name));
    }

    /**
     * The pieces on the word's own line.
     *
     * @return list<SyntaxPiece>
     */
    public function piecesOnLine(): array
    {
        $onLine = array_filter($this->pieces, static fn (SyntaxPiece $piece): bool => $piece->type->isOnLine());

        return array_values($onLine);
    }

    /**
     * The pieces after the statements of the block.
     *
     * @return list<SyntaxPiece>
     */
    public function piecesAfterBlock(): array
    {
        $afterBlock = array_filter($this->pieces, static fn (SyntaxPiece $piece): bool => $piece->type->isAfterBlock());

        return array_values($afterBlock);
    }

    /**
     * The words the syntax adds after the keyword's own: END for a block, ELSE for a block that may hold it.
     *
     * @return list<string>
     */
    public function addedWords(): array
    {
        if (! $this->isBlock) {
            return [];
        }

        $hasElse = array_any(
            $this->pieces,
            static fn (SyntaxPiece $piece): bool => $piece->type->is(SyntaxPieceType::Else),
        );

        if (! $hasElse) {
            return [
                'END',
            ];
        }

        return [
            'END',
            'ELSE',
        ];
    }

    /**
     * The syntax with one more piece at its end.
     */
    private function with(SyntaxPiece $piece): self
    {
        return clone ($this, [
            'pieces' => [
                ...$this->pieces,
                $piece,
            ],
        ]);
    }
}
