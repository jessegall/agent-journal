<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\Options\Option;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Search\Dto\SearchMatch;
use App\Engine\Search\Dto\SearchQuery;
use App\Engine\Search\Exceptions\SearchRefused;
use App\Engine\Search\Search;
use App\Engine\Search\SearchHit;
use App\Mcp\JournalTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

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
    private const int SHOWN_MATCHES = 3;

    protected string $name = 'search';

    public function __construct(private readonly Search $search) {}

    /**
     * Finds the records that hold the words where the agent looks, with the places that hold them.
     */
    public function handle(Request $request, RecordTypeRegistry $records): Response
    {
        $record = Option::fromValue($request->string('record')->toString())->map($records->referenceOf(...));
        $type = Option::fromValue($request->string('type')->toString());
        $limit = $request->integer('limit', self::LIMIT);

        $query = new SearchQuery(
            $request->string('words')->trim()->toString(),
            min(max(1, $limit), self::LIMIT_MAXIMUM),
            $record->map(static fn ($reference): string => $reference->type)->orElse($type),
            Option::fromValue($request->string('attribute')->toString()),
            $record->map(static fn ($reference): string => $reference->id),
        );

        try {
            $hits = $this->search->find($query);
        } catch (SearchRefused $refusal) {
            return Response::error($refusal->getMessage());
        }

        $shown = $record->isDefined() ? null : self::SHOWN_MATCHES;

        return Response::json(array_map(static fn (SearchHit $hit): array => self::hitOf($hit, $shown), $hits));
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
            'type' => $schema->string()->enum(array_keys($attributes))->description(__('core.mcp.tools.search.type.description')),
            'attribute' => $schema->string()->description(__('core.mcp.tools.search.attribute.description', [
                'attributes' => implode('; ', $lines),
            ])),
            'record' => $schema->string()->description(__('core.mcp.tools.search.record.description')),
            'limit' => $schema->integer()->description(__('core.mcp.tools.search.limit.description')),
        ];
    }

    /**
     * Gives a hit as its record, title, line and the places that hold the words, the line left out when the hit has none.
     *
     * @param  SearchHit  $hit
     * @param  int|null  $shown  the most places to give; all when left out
     * @return array<string, mixed>
     */
    private static function hitOf(SearchHit $hit, int|null $shown): array
    {
        $fields = [
            'record' => $hit->record->toText(),
            'title' => $hit->title,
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

        foreach ($match->part as $part) {
            $fields['part'] = $part;
        }

        return $fields;
    }
}
