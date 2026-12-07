<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\MarkContextStart;

use App\Bus\Attributes\Atomic;
use App\Drivers\Hooks\Enums\ContextStartType;
use App\Http\Navigation\Enums\Icon;
use App\Processes\Enums\Tone;
use App\States\Data\ChangeOrigin;
use App\States\Data\FactAddress;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Carbon\CarbonImmutable;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Commands\UpdateChatMark\UpdateChatMarkCommand;
use Domain\Chat\Data\MarkSnapshot;
use Domain\Chat\Dtos\MarkChange;
use Domain\Chat\Enums\CardWidth;
use Domain\Chat\Enums\StateMark;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;
use Domain\Chat\Resolvers\Scopes\AttachedToScope;
use Generator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

#[Atomic]
final readonly class MarkContextStartHandler extends ChatCommandHandler
{
    /**
     * The most chats of an agent one mark is shown in.
     */
    private const int CHAT_LIMIT = 20;

    /**
     * @param  ChatResolver<Collection<int, Chat>>  $chats
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::COLLECTION)]
        #[Scoped([
            new AttachedToScope(new Bind('agent')),
            new PredicateScope('conversations'),
            new PredicateScope('oldestUpTo', self::CHAT_LIMIT),
        ])]
        private ChatResolver $chats,

    ) {}

    /**
     * Shows the start as one mark in each chat the agent takes part in: a session start or resume as a check line, a
     * compaction or clear as a line across the whole chat.
     *
     * @return Generator<int, UpdateChatMarkCommand, RecordIdentity|null, void>
     */
    public function handle(MarkContextStartCommand $command): Generator
    {
        $snapshot = $this->snapshotOf($command->type);
        $now = CarbonImmutable::now();

        foreach ($this->chats->resolve() as $chat) {
            $occurrence = new RecordIdentity(MarkChange::OCCURRENCE_TYPE, (string) Str::ulid());

            $agent = $command->agent;

            $address = FactAddress::agentIn($agent->actorId(), $chat->id);
            $origin = ChangeOrigin::of($occurrence->id, $occurrence, $now, $agent, $address);

            yield new UpdateChatMarkCommand(MarkChange::occurrence($origin, $address, $snapshot));
        }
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
