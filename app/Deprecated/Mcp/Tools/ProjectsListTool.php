<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Tools;

use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Mcp\Data\NextAction;
use App\Deprecated\Mcp\Data\ToolResult;
use App\Deprecated\Mcp\Support\ContinuationCodec;
use App\Deprecated\Mcp\Support\McpReadContinuation;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use App\Deprecated\Projects\Dtos\CataloguePage;
use App\Deprecated\Projects\ProjectCatalogue;
use App\Deprecated\Support\IdListPage;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use App\Deprecated\Mcp\Tools\JournalReadTool;

/**
 * projects_list: every project of the installation's owner in id order, with the one the calling agent works in now
 * and its folder; an agent with no project on lists them all the same.
 *
 * @deprecated
 */
#[IsReadOnly]
#[Name('projects_list')]
#[Description('Every project of the owner, in id order, with whether you work in it now and, for that one, the folder it is in for you: give after_id and limit (1 to 100, 20 unless given), or the continuation a result gave.')]
final class ProjectsListTool extends JournalReadTool
{
    private const int DEFAULT_LIMIT = 20;

    public function __construct(
        private readonly CurrentActor $actors,
        private readonly ContinuationCodec $continuations,
        private readonly ProjectCatalogue $catalogue,
    ) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'after_id' => $this->optionalRecordIdArgument($schema),
            'limit' => $this->wholeNumberArgument($schema, IdListPage::LARGEST_LIMIT),
            'continuation' => $schema->string(),
        ];
    }

    protected function read(ToolArgumentSet $arguments): ToolResult
    {
        $cursor = $arguments->continuation();

        $filters = $this->filters($cursor, $arguments);

        $page = $this->catalogue->pageFor($this->actors->actor()->id, $filters['after_id'], $filters['limit']);

        $nextActions = $this->nextActions($page, $filters);

        return ToolResult::succeeded(['projects' => $page->projects, 'revision' => $page->revision], $nextActions);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{}|array{NextAction}
     */
    private function nextActions(CataloguePage $page, array $filters): array
    {
        if ($page->nextAfterId === null) {
            return [];
        }

        return [new NextAction($this->name(), [
            'continuation' => $this->continuations->issue(new McpReadContinuation(
                $this->name(),
                'projects',
                ['after_id' => $page->nextAfterId, 'limit' => $filters['limit']],
                0,
            )),
        ])];
    }

    /**
     * @return array<string, mixed>
     */
    private function filters(string|null $cursor, ToolArgumentSet $arguments): array
    {
        if ($cursor === null) {
            return [
                'after_id' => $arguments->optionalString('after_id'),
                'limit' => $arguments->positiveIntegerOr('limit', self::DEFAULT_LIMIT, IdListPage::LARGEST_LIMIT),
            ];
        }

        return $this->continuations->open($cursor, $this->name(), 'projects')->filters;
    }
}
