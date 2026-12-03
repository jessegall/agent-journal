<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Actors\Contracts\CurrentActor;
use App\Mcp\Attributes\VisibleToProfiles;
use App\Mcp\Data\NextAction;
use App\Mcp\Data\ToolResult;
use App\Mcp\Enums\DiscoveryProfile;
use App\Mcp\Support\Continuation;
use App\Mcp\Support\ContinuationCodec;
use App\Mcp\Support\ToolArguments;
use App\Projects\Dtos\CataloguePage;
use App\Projects\ProjectCatalogue;
use App\Support\IdListPage;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

/**
 * projects_list: every project of the installation's owner in id order, with the calling agent's access to each and
 * which one it works in now; an agent with no project on lists them all the same.
 */
#[IsReadOnly]
#[Name('projects_list')]
#[VisibleToProfiles(
    DiscoveryProfile::Agent,
    DiscoveryProfile::ReadOnlySubagent,
    DiscoveryProfile::WritingSubagent,
)]
#[Description('Every project of the owner, in id order, with your access to each (off, read_only or writable), whether you work in it now and the folder it is in for you, and the revision project_switch takes: give after_id and limit (1 to 100, 20 unless given), or the continuation a result gave.')]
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

    protected function read(ToolArguments $arguments): ToolResult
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
            'continuation' => $this->continuations->issue(new Continuation(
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
    private function filters(string|null $cursor, ToolArguments $arguments): array
    {
        if ($cursor === null) {
            return [
                'after_id' => $arguments->optionalText('after_id'),
                'limit' => $arguments->positiveIntegerOr('limit', self::DEFAULT_LIMIT, IdListPage::LARGEST_LIMIT),
            ];
        }

        return $this->continuations->open($cursor, $this->name(), 'projects')->filters;
    }
}
