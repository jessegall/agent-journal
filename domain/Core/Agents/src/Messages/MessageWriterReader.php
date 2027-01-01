<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Messages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\ActorOriginReader;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Actors\Dto\ActorOrigin;
use App\Engine\Actors\JournalActor;
use App\Engine\Options\Option;
use App\Engine\Triggers\Enums\MessageSender;
use Domain\Core\Agents\Dto\MessageWriter;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\OutsideHoldReader;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads who wrote messages. Only a user reads as the agent's user; whoever is no user, agent or the journal is outside.
 */
#[Scoped]
final readonly class MessageWriterReader
{
    public function __construct(
        private ActorNameReader $names,
        private UserReader $users,
        private ActorOriginReader $origins,
        private OutsideHoldReader $holds,
    ) {}

    /**
     * The writers by their id.
     *
     * @param  list<string>  $writerIds
     * @return array<string, MessageWriter>
     */
    public function writersOf(array $writerIds): array
    {
        $names = $this->names->namesOf($writerIds);
        $userIds = array_map(static fn (Actor $user): string => $user->actorId(), $this->users->among($writerIds));
        $otherIds = array_values(array_diff($writerIds, $userIds, [JournalActor::ID]));
        $agentIds = self::agentsAmong($otherIds);
        $outsideIds = array_values(array_diff($otherIds, $agentIds));
        $origins = $this->origins->originsOf($outsideIds);
        $writers = [];

        foreach ($names as $writerId => $name) {
            $writers[$writerId] = match (true) {
                in_array($writerId, $agentIds, true) => $this->agentOf($writerId, $name),
                in_array($writerId, $userIds, true) => self::userOf($name),
                JournalActor::hasId($writerId) => self::journalOf($name),
                default => self::outsiderOf($name, Option::fromArraysValue($origins, $writerId)),
            };
        }

        return $writers;
    }

    /**
     * The agents among the writers whose actor IDs belong to neither a user nor the journal.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    private static function agentsAmong(array $actorIds): array
    {
        if ($actorIds === []) {
            return [];
        }

        return Agent::query()->forActorIds($actorIds)->pluck('actor_id')->map(strval(...))->values()->all();
    }

    /**
     * An agent here, by its name alone, without the marks that would make it read as anyone else.
     */
    private function agentOf(string $writerId, string $name): MessageWriter
    {
        $warnings = $this->holds->warningsOf($writerId);

        return new MessageWriter($name, OutsideText::nameOf($name), MessageSender::Agent, $warnings);
    }

    /**
     * A user, whose words are those of the agent's user.
     */
    private static function userOf(string $name): MessageWriter
    {
        $label = __('agents.messages.text.user', ['name' => $name]);

        return new MessageWriter($name, $label, MessageSender::User);
    }

    /**
     * The journal, which no user wrote.
     */
    private static function journalOf(string $name): MessageWriter
    {
        $label = __('agents.messages.text.journal', ['name' => $name]);

        return new MessageWriter($name, $label, MessageSender::Journal);
    }

    /**
     * Someone of another journal, or of none the journal knows any more, such as a deleted user.
     *
     * @param  string  $name
     * @param  Option<ActorOrigin>  $origin
     * @return MessageWriter
     */
    private static function outsiderOf(string $name, Option $origin): MessageWriter
    {
        $safeName = OutsideText::nameOf($name);

        $label = $origin
            ->map(static fn (ActorOrigin $known): string => self::labelOf($safeName, $known))
            ->getOrElse(__('agents.messages.text.unknown_writer', ['name' => $safeName]));

        return new MessageWriter($safeName, $label, MessageSender::Outside);
    }

    /**
     * The name of someone of another journal, with that journal.
     */
    private static function labelOf(string $safeName, ActorOrigin $origin): string
    {
        $key = $origin->isAgent ? 'agents.messages.text.outside_agent' : 'agents.messages.text.outside_person';

        return __($key, [
            'name' => $safeName,
            'journal' => OutsideText::nameOf($origin->journalName),
        ]);
    }
}
