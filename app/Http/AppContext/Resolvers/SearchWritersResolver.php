<?php

declare(strict_types=1);

namespace App\Http\AppContext\Resolvers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Actors\CurrentActor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Dto\RecordReceiver;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Spotlight\Contracts\SearchedChatSource;
use App\Http\Spotlight\Data\SearchWriterData;
use App\Http\Support\RecordReceiverReader;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Override;

/**
 * The people and agents a search can ask what they wrote, those holding the words typed in the list when there are any.
 *
 * @implements PageResolver<list<SearchWriterData>>
 */
final readonly class SearchWritersResolver implements PageResolver
{
    /**
     * The most agents the list offers.
     */
    private const int AGENT_MAXIMUM = 20;

    /**
     * The most people the list offers.
     */
    private const int PERSON_MAXIMUM = 20;

    public function __construct(
        private Request $request,
        private UserReader $users,
        private ActorNameReader $names,
        private RecordReceiverReader $agents,
        private CurrentActor $current,
        private Journal $journal,
    ) {}

    /**
     * The people, the viewer first, then the agents, each with the chat the viewer may read.
     *
     * @return list<SearchWriterData>
     */
    #[Override]
    public function resolve(): array
    {
        $words = Option::fromValue($this->request->string('writerWords')->trim()->toString());

        return [...$this->people($words), ...$this->agentsFor($words)];
    }

    /**
     * The people whose name holds the words.
     *
     * @param  Option<string>  $words
     * @return list<SearchWriterData>
     */
    private function people(Option $words = new None()): array
    {
        $viewerId = $this->current->actor()->actorId();
        $names = $this->names->namesOf(array_map(static fn (Actor $user): string => $user->actorId(), $this->users->all()));

        foreach ($words as $wanted) {
            $names = array_filter($names, Str::contains(?, $wanted, true));
        }

        uksort($names, static fn (string $one, string $other): int => ($other === $viewerId) <=> ($one === $viewerId));

        return array_map(
            static fn (string $id, string $name): SearchWriterData => new SearchWriterData(
                $id,
                $name,
                new None(),
                new None(),
                $id === $viewerId,
                false,
            ),
            array_keys(array_slice($names, 0, self::PERSON_MAXIMUM, true)),
            array_slice($names, 0, self::PERSON_MAXIMUM, true),
        );
    }

    /**
     * The newest agents whose name or chat holds the words.
     *
     * @param  Option<string>  $words
     * @return list<SearchWriterData>
     */
    private function agentsFor(Option $words = new None()): array
    {
        $agents = $this->agents->newest(self::AGENT_MAXIMUM, $words);
        $chats = $this->chatNamesOf(array_column($agents, 'actorId'));

        return array_map(
            static fn (RecordReceiver $agent): SearchWriterData => new SearchWriterData(
                $agent->actorId,
                $agent->name,
                Option::fromArraysValue($chats, $agent->actorId),
                new Some($agent->mark),
                false,
                true,
            ),
            $agents,
        );
    }

    /**
     * The chats of the agents the viewer may read, by actor id.
     *
     * @param  list<string>  $actorIds
     * @return array<string, string>
     */
    private function chatNamesOf(array $actorIds): array
    {
        $names = [];

        foreach ($this->journal->extensions()->implementing(SearchedChatSource::class)->make() as $source) {
            $names += $source->chatNamesOf($actorIds);
        }

        return $names;
    }
}
