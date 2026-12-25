<?php

declare(strict_types=1);

namespace Domain\Instructions\Data;

use App\Enums\Icon;
use App\Http\Data\RecordReaderData;
use Domain\Instructions\Models\UserInstruction;

/**
 * A piece of instructions as the reader beside its list shows it, built from the model.
 */
final class UserInstructionReaderData extends RecordReaderData
{
    /**
     * The piece with whether agents read it and its Markdown.
     */
    public static function fromUserInstruction(UserInstruction $instruction): RecordReaderData
    {
        return self::titled($instruction->name)
            ->withIcon(Icon::Journal)
            ->withSubtitle($instruction->stateLabel())
            ->withMarkdownBody($instruction->body);
    }
}
