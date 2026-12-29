<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\QueryMemory;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\Dto\OwnerChoice;
use App\Engine\Records\Enums\OwnerGroup;
use App\Engine\Records\OwnerChoiceReader;
use App\Engine\Records\RecordReference;
use App\Engine\Search\Dto\SearchMatch;
use App\Engine\Search\Dto\SearchPart;
use App\Engine\Search\Dto\SearchQuery;
use App\Engine\Search\Exceptions\SearchRefused;
use App\Engine\Search\Search;
use App\Engine\Search\SearchHit;
use App\Mcp\Attributes\AlwaysLoaded;
use App\Mcp\JournalTool;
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
        private readonly OwnerChoiceReader $owners,
        private readonly ActorUserReader $users,
        private readonly QueryMemory $queries,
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

        $query = $this->queryOf($request, $record);

        try {
            $hits = $this->search->findEverywhere($query);
        } catch (SearchRefused $refusal) {
            return Response::error($refusal->getMessage());
        }

        $elsewhere = $hits === [] ? $this->countAmongAll($query) : 0;

        if ($elsewhere > 0) {
            return Response::text(trans_choice('core.mcp.tools.search.found_elsewhere', $elsewhere));
        }

        $shown = $record->isDefined() ? PHP_INT_MAX : self::shownLimitOf($hits);
        $names = $this->writerNamesIn($hits);

        return Response::json(array_map(self::hitOf(?, $shown, $names), $hits));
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
     * The names of those who wrote the parts the hits show, by their actor id.
     *
     * @param  list<SearchHit>  $hits
     * @return array<string, string>
     */
    private function writerNamesIn(array $hits): array
    {
        $matches = array_merge(...array_column($hits, 'matches'));
        $writerIds = [];

        foreach ($matches as $match) {
            foreach ($match->part as $part) {
                $writerIds[$part->writerId] = $part->writerId;
            }
        }

        return $this->names->namesOf(array_values($writerIds));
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

        $query = new SearchQuery(
            $words,
            min($requested, self::LIMIT_MAXIMUM),
            $type,
            $attribute,
            viewer: $this->current->acting()->map($this->users->withUser(...)),
            owner: new Some($this->owners->read($request->string('owner')->toString(), OwnerGroup::WITHOUT_PROJECT)),
        );

        return $record->map($query->within(...))->getOrElse($query);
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
     * @return array<string, mixed>
     */
    private static function hitOf(SearchHit $hit, int $shown, array $names): array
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

        $fields['matches'] = array_map(self::matchOf(?, $names), self::shownMatchesOf($hit, $shown));

        return $fields;
    }

    /**
     * The places of the hit to show: all of them, or else so many with each message once.
     *
     * @param  SearchHit  $hit
     * @param  int  $shown
     * @return list<SearchMatch>
     */
    private static function shownMatchesOf(SearchHit $hit, int $shown): array
    {
        if ($shown >= count($hit->matches)) {
            return $hit->matches;
        }

        $places = [];

        foreach ($hit->matches as $index => $match) {
            $key = $match->part->map(static fn (SearchPart $part): string => $part->id)->getOrElse((string) $index);

            $places[$key] ??= $match;
        }

        return array_slice(array_values($places), 0, $shown);
    }

    /**
     * Gives a place that holds the words, with the number of the part it stands in when it stands in one, and of a
     * message its id, its writer and its time.
     *
     * @param  SearchMatch  $match
     * @param  array<string, string>  $names
     * @return array<string, mixed>
     */
    private static function matchOf(SearchMatch $match, array $names): array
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
        }

        return $fields;
    }
}
