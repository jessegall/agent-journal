<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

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
     * The limit.
     */
    private const int LIMIT = 20;

    protected string $name = 'search';

    /**
     * Finds the records that match the words and gives them as hits.
     */
    public function handle(Request $request, Search $search): Response
    {
        $words = $request->string('words')->toString();
        $hits = $search->find($words, self::LIMIT);

        return Response::json(array_map(self::hitOf(...), $hits));
    }

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return ['words' => $schema->string()->description(__('core.mcp.tools.search.words.description'))->required()];
    }

    /**
     * Gives a hit as its record, title and line, the line left out when the hit has none.
     *
     * @param  SearchHit  $hit
     * @return array{record: string, title: string, line?: string}
     */
    private static function hitOf(SearchHit $hit): array
    {
        $fields = [
            'record' => $hit->record->toText(),
            'title' => $hit->title,
        ];

        foreach ($hit->line as $line) {
            $fields['line'] = $line;
        }

        return $fields;
    }
}
