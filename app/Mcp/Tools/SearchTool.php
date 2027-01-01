<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Actors\OutsiderLabels;
use App\Engine\Domains\QueryMemory;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\Dto\OwnerChoice;
use App\Engine\Records\Enums\OwnerGroup;
use App\Engine\Records\OwnerChoiceReader;
use App\Engine\Records\RecordReference;
use App\Engine\Search\Dto\SearchedMoment;
use App\Engine\Search\Dto\SearchMatch;
use App\Engine\Search\Dto\SearchQuery;
use App\Engine\Search\Dto\SearchTerms;
use App\Engine\Search\Dto\SearchWriting;
use App\Engine\Search\Enums\SearchMatching;
use App\Engine\Search\Exceptions\SearchRefused;
use App\Engine\Search\Search;
use App\Engine\Search\SearchHit;
use App\Engine\States\OutsideWordsReader;
use App\Mcp\Attributes\AlwaysLoaded;
use App\Mcp\JournalTool;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[AlwaysLoaded]
#[Name('search')]
#[Description('core.mcp.tools.search.description')]
final class SearchTool extends JournalTool
{
    /**
     * How many records a search gives when the agent names no limit.
     */
    private const int LIMIT = 20;

    /**
     * The most records a search may give.
     */
    private const int LIMIT_MAXIMUM = 100;

    /**
     * The word that stands for every user as a writer.
     */
    private const string EVERY_USER = 'user';

    /**
     * The most places each record shows, unless the search looks inside one record.
     */
    private const int SHOWN_MATCH_LIMIT = 3;

    /**
     * The most messages all chats show together, so the answer stays short enough to arrive whole.
     */
    private const int SHOWN_PART_LIMIT = 40;

    public function __construct(
        private readonly Search $search,
        private readonly CurrentActor $current,
        private readonly ActorNameReader $names,
        private readonly OutsiderLabels $outsiders,
        private readonly OwnerChoiceReader $owners,
        private readonly ActorUserReader $users,
        private readonly QueryMemory $queries,
        private readonly UserReader $userReader,
        private readonly OutsideWordsReader $outside,
    ) {}

    /**
     * Finds the records that hold the words where the agent looks, with the places that hold them. A search that finds
     * nothing among the agent's own says how many there are of others.
     */
    public function handle(Request $request, RecordTypeRegistry $records): Response
    {
        // A search changes nothing and asks who sees what once for each sort of record, so each question is sent once.
        return $this->queries->during(fn (): Response => $this->answerTo($request, $records));
    }

    /**
     * The hits of the search the request asks for, or why it is refused.
     */
    private function answerTo(Request $request, RecordTypeRegistry $records): Response
    {
        $record = Option::fromValue($request->string('record')->toString())->map($records->referenceOf(...));

        try {
            $query = $this->queryOf($request, $record);
            $hits = $this->search->findEverywhere($query);
        } catch (SearchRefused $refusal) {
            return Response::error($refusal->getMessage());
        }

        $elsewhere = $this->countedElsewhere($hits, $query);

        if ($elsewhere > 0) {
            return Response::text(trans_choice('core.mcp.tools.search.found_elsewhere', $elsewhere));
        }

        $shown = $this->shownLimit($hits, $record);
        $writerIds = self::writerIdsIn($hits);
        $names = $this->names->namesOf($writerIds);
        $labels = $this->outsiders->labelsOf($writerIds);

        $answered = array_map(self::hitOf(?, $shown, $names, $labels), $hits);

        return Response::json(array_map($this->withoutClosedWords(?, ?, $shown, $labels), $hits, $answered));
    }

    /**
     * The hit as answered, with each line that holds closed words from outside replaced by who wrote them.
     *
     * @param  SearchHit  $hit
     * @param  array<string, mixed>  $fields
     * @param  int  $shown  the most places the hit shows
     * @param  array<string, string>  $outsiders  the label of each writer from outside, by actor id
     * @return array<string, mixed>
     */
    private function withoutClosedWords(SearchHit $hit, array $fields, int $shown, array $outsiders): array
    {
        $matches = [];

        foreach ($hit->shownMatches($shown) as $place => $match) {
            $matches[] = $this->openedMatchOf($hit, $match, $fields['matches'][$place], $outsiders);
        }

        return [
            ...$fields,
            'matches' => $matches,
        ];
    }

    /**
     * The answered match, without its line when those words are closed to the agent.
     *
     * @param  SearchHit  $hit
     * @param  SearchMatch  $match
     * @param  array<string, mixed>  $fields
     * @param  array<string, string>  $outsiders  the label of each writer from outside, by actor id
     * @return array<string, mixed>
     */
    private function openedMatchOf(SearchHit $hit, SearchMatch $match, array $fields, array $outsiders): array
    {
        $writerIds = self::writerOf($match)->filter(array_key_exists(?, $outsiders));

        foreach ($writerIds as $writerId) {
            foreach ($this->outside->closedWriterOf($writerId, $hit->record->id) as $writer) {
                return [
                    ...$fields,
                    'from' => $writer,
                    'line' => __('core.mcp.closed_words'),
                ];
            }
        }

        return $fields;
    }

    /**
     * How many places each hit shows: more when only a few chats hold the words.
     *
     * @param  list<SearchHit>  $hits
     * @return int
     */
    private static function shownLimitOf(array $hits): int
    {
        $chats = array_filter($hits, static fn (SearchHit $hit): bool => $hit->partCount > 0);

        if ($chats === []) {
            return self::SHOWN_MATCH_LIMIT;
        }

        return max(self::SHOWN_MATCH_LIMIT, intdiv(self::SHOWN_PART_LIMIT, count($chats)));
    }

    /**
     * The actor who wrote the place; none when its record says nobody.
     *
     * @param  SearchMatch  $match
     * @return Option<string>
     */
    private static function writerOf(SearchMatch $match): Option
    {
        return $match->writing->flatMap(static fn (SearchWriting $writing): Option => $writing->writerId);
    }

    /**
     * The ids of those who wrote the places the hits show.
     *
     * @param  list<SearchHit>  $hits
     * @return list<string>
     */
    private static function writerIdsIn(array $hits): array
    {
        $matches = array_merge(...array_column($hits, 'matches'));
        $writerIds = [];

        foreach ($matches as $match) {
            foreach (self::writerOf($match) as $writerId) {
                $writerIds[$writerId] = $writerId;
            }
        }

        return array_values($writerIds);
    }

    /**
     * How many records of everybody hold the words of a search that found nothing among the records of some. The help
     * belongs to nobody, so that search looked there already.
     */
    private function countAmongAll(SearchQuery $query): int
    {
        $chosen = $query->owner->filterNot(static fn (OwnerChoice $owner): bool => $owner->isEverybody());

        if ($chosen->isEmpty()) {
            return 0;
        }

        return $this->search->countRecords($query->amongAll(self::LIMIT_MAXIMUM));
    }

    /**
     * The words to find and where to look for them, in one record when the agent names one.
     *
     * @param  Request  $request
     * @param  Option<RecordReference>  $record
     * @return SearchQuery
     */
    private function queryOf(Request $request, Option $record = new None()): SearchQuery
    {
        $type = Option::fromValue($request->string('type')->toString());
        $attribute = Option::fromValue($request->string('attribute')->toString());
        $words = $request->string('words')->trim()->toString();
        $requested = max(1, $request->integer('limit', self::LIMIT));

        $matching = Option::fromValue($request->string('match')->toString())
            ->map(self::matchingOf(...))
            ->getOrElse(SearchMatching::Phrase);

        self::assertLookedFor(new SearchTerms($words, $matching));

        $writer = Option::fromValue($request->string('from')->trim()->toString());
        $after = Option::fromValue($request->string('after')->trim()->toString());
        $before = Option::fromValue($request->string('before')->trim()->toString());

        $query = new SearchQuery(
            $words,
            min($requested, self::LIMIT_MAXIMUM),
            $type,
            $attribute,
            viewer: $this->current->acting()->map($this->users->withUser(...)),
            owner: new Some($this->owners->read($request->string('owner')->toString(), OwnerGroup::WITHOUT_PROJECT)),
            matching: $matching,
            writerIds: $writer->map($this->writerIdsOf(...)),
            after: $after->map(static fn (string $moment): CarbonImmutable => self::momentOf($moment)->first),
            before: $before->map(static fn (string $moment): CarbonImmutable => self::momentOf($moment)->last),
        );

        return $record->map($query->within(...))->getOrElse($query);
    }

    /**
     * The actors a writer names: every user for the word user, else the one with that id.
     *
     * @param  string  $writer
     * @return list<string>
     */
    private function writerIdsOf(string $writer): array
    {
        if ($writer === self::EVERY_USER) {
            return $this->userReader->ids();
        }

        return [Str::afterLast($writer, ':')];
    }

    /**
     * Refuses words that are all too short to be looked for one by one.
     */
    private static function assertLookedFor(SearchTerms $terms): void
    {
        if (Option::fromValue($terms->words)->isDefined() && $terms->sought() === []) {
            throw SearchRefused::wordsTooShort($terms->words);
        }
    }

    /**
     * The way of matching the word names; refused for a word that names none.
     */
    private static function matchingOf(string $matching): SearchMatching
    {
        return SearchMatching::tryFrom($matching)
            ?? throw SearchRefused::unknownMatching($matching, array_column(SearchMatching::cases(), 'value'));
    }

    /**
     * The first and last moment of a day or a time; refused for text that writes neither.
     */
    private static function momentOf(string $moment): SearchedMoment
    {
        return SearchedMoment::read($moment)->getOrThrow(SearchRefused::unreadableMoment($moment));
    }

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        $attributes = $this->search->attributes();

        $lines = array_map(
            static fn (string $type, array $searched): string => $type.': '.implode(', ', $searched),
            array_keys($attributes),
            $attributes,
        );

        return [
            'words' => $schema->string()->description(__('core.mcp.tools.search.words.description'))->required(),
            'type' => $schema->string()
                ->enum(array_keys($attributes))
                ->description(__('core.mcp.tools.search.type.description')),
            'attribute' => $schema->string()->description(__('core.mcp.tools.search.attribute.description', [
                'attributes' => implode('; ', $lines),
            ])),
            'record' => $schema->string()->description(__('core.mcp.tools.search.record.description')),
            'match' => $schema->string()
                ->enum(array_column(SearchMatching::cases(), 'value'))
                ->description(__('core.mcp.tools.search.match.description')),
            'from' => $schema->string()->description(__('core.mcp.tools.search.from.description')),
            'after' => $schema->string()->description(__('core.mcp.tools.search.after.description')),
            'before' => $schema->string()->description(__('core.mcp.tools.search.before.description')),
            'owner' => $schema->string()->description(__('core.mcp.tools.search.owner.description')),
            'limit' => $schema->integer()->description(__('core.mcp.tools.search.limit.description')),
        ];
    }

    /**
     * Gives a hit as its record, address, title and the places that hold the words.
     *
     * @param  SearchHit  $hit
     * @param  int  $shown  the most places to give
     * @param  array<string, string>  $names  the names of writers, by their actor id
     * @param  array<string, string>  $labels  what says of a writer from outside this journal, by their actor id
     * @return array<string, mixed>
     */
    private static function hitOf(SearchHit $hit, int $shown, array $names, array $labels): array
    {
        $root = url('/');

        $fields = [
            'record' => $hit->record->toText(),
            'title' => $hit->title,
            'href' => Str::after($hit->address, $root),
        ];

        foreach ($hit->line as $line) {
            $fields['line'] = $line;
        }

        if ($hit->partCount > 0) {
            $fields['messages'] = $hit->partCount;
        }

        $fields['matches'] = array_map(self::matchOf(?, $names, $labels), $hit->shownMatches($shown));

        return $fields;
    }

    /**
     * Gives a place that holds the words, with the number of the part it stands in when it stands in one, and of a
     * message its id, its writer and its time.
     *
     * @param  SearchMatch  $match
     * @param  array<string, string>  $names
     * @param  array<string, string>  $labels
     * @return array<string, mixed>
     */
    private static function matchOf(SearchMatch $match, array $names, array $labels): array
    {
        $fields = [
            'attribute' => $match->attribute,
            'lineNumber' => $match->lineNumber,
            'line' => $match->line,
        ];

        foreach ($match->section as $section) {
            $fields['part'] = $section;
        }

        foreach ($match->part as $part) {
            $fields['message'] = $part->id;
            $fields['from'] = $names[$part->writerId] ?? $part->writerId;
            $fields['at'] = $part->writtenAt->toIso8601String();

            foreach (Option::fromArraysValue($labels, $part->writerId) as $label) {
                $fields['outside'] = $label;
            }
        }

        return $fields;
    }

    /**
     * How many hits are elsewhere, when there are none here.
     *
     * @param  array<array-key, mixed>  $hits
     * @param  SearchQuery  $query
     * @return int
     */
    private function countedElsewhere(array $hits, SearchQuery $query): int
    {
        if ($hits !== []) {
            return 0;
        }

        return $this->countAmongAll($query);
    }

    /**
     * How many hits are shown.
     *
     * @param  list<SearchHit>  $hits
     * @param  Option<mixed>  $record
     * @return int
     */
    private function shownLimit(array $hits, Option $record = new None()): int
    {
        if ($record->isDefined()) {
            return PHP_INT_MAX;
        }

        return self::shownLimitOf($hits);
    }
}
