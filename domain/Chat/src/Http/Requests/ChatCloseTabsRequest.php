<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use Domain\Chat\Enums\ChatTabSide;
use Domain\Chat\Http\Requests\Concerns\ChecksChatInput;
use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class ChatCloseTabsRequest extends ChatRequest implements ChecksChatInput
{
    /**
     * Which tabs the address says to close.
     */
    public function side(): ChatTabSide
    {
        return ChatTabSide::from((string) $this->route('side'));
    }
}
