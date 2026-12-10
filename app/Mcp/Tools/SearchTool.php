<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\Search\Search;
use App\Engine\Search\SearchHit;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Finds the records of every domain that hold some words, each written type:id.')]
final class SearchTool extends Tool
{
    private const int LIMIT = 20;

    protected string $name = 'search';

    public function handle(Request $request, Search $search): Response
    {
        $words = $request->string('words')->toString();
        $hits = $search->find($words, self::LIMIT);

        return Response::json(array_map(self::hitOf(...), $hits));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'words' => $schema->string()->description('The words to find.')->required(),
        ];
    }

    /**
     * @return array{record: string, title: string, line: string}
     */
    private static function hitOf(SearchHit $hit): array
    {
        return [
            'record' => $hit->record->toText(),
            'title' => $hit->title,
            'line' => $hit->line,
        ];
    }
}
