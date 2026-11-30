<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Windows;

use App\Web\Creation\Contracts\ContextWindowBuilder;
use App\Web\Creation\SurfaceContext;
use Domain\Chat\Data\ChatWindowData;
use Domain\Chat\Support\ChatReader;
use Illuminate\Http\Request;

final readonly class ChatWindowBuilder implements ContextWindowBuilder
{
    public function __construct(private ChatReader $chat) {}

    public function build(SurfaceContext $context): ChatWindowData
    {
        $props = $this->pane($context->visit());

        return $props;
    }

    private function pane(Request $visit): ChatWindowData
    {
        return $this->chat->fill($visit, ChatWindowData::build())->finish();
    }
}
