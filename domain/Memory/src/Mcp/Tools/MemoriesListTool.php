<?php

declare(strict_types=1);

namespace Domain\Memory\Mcp\Tools;

use App\Actors\Contracts\CurrentActor;
use App\Mcp\Contracts\NumberedPageReader as NumberedPageReaderContract;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ListedPage;
use App\Mcp\Support\ToolArgumentSet;
use App\Mcp\Tools\JournalReadTool;
use App\Support\Resolver\RecordPage;
use Domain\Memory\Dtos\Support\MemoryPageSelection;
use Domain\Memory\Support\Mcp\MemoryPageResolver;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

/**
 * @deprecated
 */
#[IsReadOnly]
#[Name('memories_list')]
#[Description('List your memories by weight, with text previews and revision numbers.')]
final class MemoriesListTool extends JournalReadTool
{
    public function __construct(
        private readonly CurrentActor $actors,
        private readonly NumberedPageReaderContract $pages,
    ) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'page' => $schema->integer()->min(1),
            'continuation' => $schema->string(),
        ];
    }

    protected function read(ToolArgumentSet $arguments): ToolResult
    {
        return $this->pages->reply(
            $this->name(),
            $arguments,
            fn (ToolArgumentSet $initialArguments) => ['page' => $initialArguments->positiveIntegerOr('page', 1)],
            fn (ToolArgumentSet $filters) => $this->page($filters->positiveInteger('page')),
        );
    }

    private function page(int $number): ListedPage
    {
        $recordPage = new RecordPage($number, MemoryPageResolver::PER_PAGE);
        $selection = new MemoryPageSelection($this->actors->actor(), $recordPage);
        $page = MemoryPageResolver::of($selection)->resolve();
        $cards = [];

        foreach ($page->cards as $memory) {
            $cards[$memory->id] = [
                'memory_id' => $memory->id,
                'number' => $memory->number,
                'preview' => mb_strimwidth($memory->text, 0, 160, '…'),
                'weight' => $memory->weight,
                'revision' => $memory->revision,
            ];
        }

        return new ListedPage($cards, $page->page, $page->perPage, $page->total);
    }
}
