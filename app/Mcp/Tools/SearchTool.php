<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\Enums\Whose;
use App\Engine\Records\RecordReference;
use App\Engine\Search\Dto\SearchMatch;
use App\Engine\Search\Dto\SearchQuery;
use App\Engine\Search\Exceptions\SearchRefused;
use App\Engine\Search\Search;
use App\Engine\Search\SearchHit;
use App\Mcp\JournalTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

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

    public function __construct(private readonly Search $search, private readonly CurrentActor $current) {}

    /**
     * Finds the records that hold the words where the agent looks, with the places that hold them. A search that finds
     * nothing among the agent's own says how many there are of others.
     */
    public function handle(Request $request, RecordTypeRegistry $records): Response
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

        $shown = $record->isDefined() ? PHP_INT_MAX : self::SHOWN_MATCH_LIMIT;

        return Response::json(array_map(self::hitOf(?, $shown), $hits));
    }

    /**
     * How many records of everybody hold the words of a search that looked at the records of some.
     */
    private function countAmongAll(SearchQuery $query): int
    {
        if ($query->whose->is(Whose::All)) {
            return 0;
        }

        return count($this->search->findEverywhere($query->amongAll(self::LIMIT_MAXIMUM)));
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
        $viewer = $this->current->acting();

        $query = new SearchQuery(
            $words,
            min($requested, self::LIMIT_MAXIMUM),
            $type,
            $attribute,
            viewer: $viewer,
            whose: $request->enum('whose', Whose::class, Whose::Own),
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
            'whose' => $schema->string()
                ->enum(array_column(Whose::WITHOUT_PROJECT, 'value'))
                ->description(__('core.mcp.tools.search.whose.description')),
            'limit' => $schema->integer()->description(__('core.mcp.tools.search.limit.description')),
        ];
    }

    /**
     * Gives a hit as its record, address, title and the places that hold the words.
     *
     * @param  SearchHit  $hit
     * @param  int  $shown  the most places to give
     * @return array<string, mixed>
     */
    private static function hitOf(SearchHit $hit, int $shown): array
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

        $fields['matches'] = array_map(self::matchOf(...), array_slice($hit->matches, 0, $shown));

        return $fields;
    }

    /**
     * Gives a place that holds the words, with the number of the part it stands in when it stands in one.
     *
     * @param  SearchMatch  $match
     * @return array<string, mixed>
     */
    private static function matchOf(SearchMatch $match): array
    {
        $fields = [
            'attribute' => $match->attribute,
            'lineNumber' => $match->lineNumber,
            'line' => $match->line,
        ];

        foreach ($match->section as $section) {
            $fields['part'] = $section;
        }

        return $fields;
    }
}
