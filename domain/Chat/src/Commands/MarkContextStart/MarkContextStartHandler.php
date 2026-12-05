<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\MarkContextStart;

use App\Bus\Attributes\AtomicChildren;
use App\Drivers\Hooks\Enums\ContextStartType;
use App\Http\Navigation\Enums\Icon;
use App\Processes\Enums\Tone;
use App\States\Data\ChangeOrigin;
use App\States\Data\FactAddress;
use App\Support\Data\RecordIdentity;
use Carbon\CarbonImmutable;
use Domain\Chat\Commands\ProjectChatMark\ProjectChatMarkCommand;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Data\MarkSnapshot;
use Domain\Chat\Dtos\MarkChange;
use Domain\Chat\Enums\CardWidth;
use Domain\Chat\Enums\StateMark;
use Domain\Chat\Support\ChatCatalogue;
use Generator;
use Illuminate\Support\Str;

#[AtomicChildren('Every chat the agent takes part in shows the start together.')]
final readonly class MarkContextStartHandler extends ChatCommandHandler
{
    public function __construct(private ChatCatalogue $chats) {}

    /**
     * Shows the start as one mark in each chat the agent takes part in: a session start or resume as a check line, a
     * compaction or clear as a line across the whole chat.
     *
     * @return Generator<int, ProjectChatMarkCommand, RecordIdentity|null, null>
     */
    public function handle(MarkContextStartCommand $command): Generator
    {
        $snapshot = $this->snapshotOf($command->type);
        $now = CarbonImmutable::now();

        foreach ($this->chats->chatIdsOf($command->agent) as $chatId) {
            $occurrence = new RecordIdentity(MarkChange::OCCURRENCE_TYPE, (string) Str::ulid());
            $address = FactAddress::agentIn($command->agent->actorId(), $chatId);
            $origin = ChangeOrigin::of($occurrence->id, $occurrence, $now, $command->agent, $address);

            yield new ProjectChatMarkCommand(MarkChange::occurrence($origin, $address, $snapshot));
        }

        return null;
    }

    private function snapshotOf(ContextStartType $type): MarkSnapshot
    {
        return match ($type) {
            ContextStartType::Start => $this->checked('Session started', 'Started'),
            ContextStartType::Resume => $this->checked('Session resumed', 'Resumed'),
            ContextStartType::Compact => $this->acrossTheChat('Context compacted', 'Compacted'),
            ContextStartType::Clear => $this->acrossTheChat('Context cleared', 'Cleared'),
        };
    }

    private function checked(string $line, string $status): MarkSnapshot
    {
        return MarkSnapshot::bounded($line, Icon::Done, Tone::Neutral, $status, StateMark::Done, '', null);
    }

    private function acrossTheChat(string $line, string $status): MarkSnapshot
    {
        return MarkSnapshot::bounded($line, Icon::Compacted, Tone::Neutral, $status, null, '', null, CardWidth::Full);
    }
}
