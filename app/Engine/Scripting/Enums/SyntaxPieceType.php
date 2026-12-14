<?php

declare(strict_types=1);

namespace App\Engine\Scripting\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What one piece after a word of the script language holds.
 */
enum SyntaxPieceType: string
{
    use ComparesSelf;
    case Text = 'text';
    case Value = 'value';
    case Condition = 'condition';
    case Name = 'name';
    case Arguments = 'arguments';
    case Else = 'else';
    case NewName = 'new_name';
    case AssignedValue = 'assigned_value';
    case List = 'list';
    case Alias = 'alias';
    case Choice = 'choice';

    /**
     * Whether the piece stands after the statements of a block, as ELSE does, rather than on the word's own line.
     */
    public function isAfterBlock(): bool
    {
        return $this === self::Else;
    }

    /**
     * Whether the piece stands on the word's own line.
     */
    public function isOnLine(): bool
    {
        return $this !== self::Else;
    }
}
