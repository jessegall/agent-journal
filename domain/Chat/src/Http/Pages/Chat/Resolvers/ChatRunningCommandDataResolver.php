<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chat\Resolvers;

use App\Deprecated\Http\Data\RunningCommandData;
use App\Deprecated\Http\Pages\PageDataResolver;
use Domain\Chat\Http\Support\ConversationPager;
use Domain\Chat\Http\Support\SelectedChat;
use Domain\Chat\Models\Chat;
use Illuminate\Container\Attributes\Scoped;
use Spatie\LaravelData\Optional;

/**
 * The tool call the shown chat's agent runs or ran last, read again when it changes; none before its first call.
 *
 * @extends PageDataResolver<RunningCommandData|null>
 */
#[Scoped]
final class ChatRunningCommandDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly SelectedChat $selected,
        private readonly ConversationPager $pages,
    ) {}

    protected function resolveValue(): RunningCommandData|null
    {
        $command = $this->selected->chat()
            ->map(fn (Chat $chat) => $this->pages->runningCommand($this->selected->agentIn($chat)))
            ->getOrElse(Optional::create());

        if ($command instanceof Optional) {
            return null;
        }

        return $command;
    }
}
