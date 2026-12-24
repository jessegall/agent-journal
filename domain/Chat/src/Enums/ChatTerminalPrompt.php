<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Drivers\Enums\ToolType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The sign a line of the chat's terminal starts with: a shell command, a journal command, or a file or web page the
 * agent read.
 */
#[TypeScript]
enum ChatTerminalPrompt: string
{
    use ComparesSelf;
    case Shell = '$';
    case Journal = '#';
    case File = '>';

    /**
     * The prompt of a line by its tool's type and its text: a shell line that calls the journal is a journal command.
     */
    public static function of(ToolType $type, string $text): self
    {
        if ($type->isOneOf(ToolType::Read, ToolType::Web)) {
            return self::File;
        }

        if (str_starts_with($text, 'journal ')) {
            return self::Journal;
        }

        return self::Shell;
    }
}
