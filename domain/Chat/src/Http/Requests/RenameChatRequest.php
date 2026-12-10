<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Deprecated\Http\Requests\RenameRequest;
use Domain\Chat\Dtos\StartAgentChatInput;
use Illuminate\Container\Attributes\Scoped;

/**
 * @deprecated
 */
#[Scoped]
final class RenameChatRequest extends RenameRequest
{
    protected function characterLimit(): int
    {
        return StartAgentChatInput::TITLE_CHARACTER_LIMIT;
    }
}
