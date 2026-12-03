<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Actors\Contracts\ActorTypes;
use App\Assignments\Contracts\AssigneeRepository;
use App\Assignments\CursorPage;
use App\Mcp\Attributes\VisibleToProfiles;
use App\Mcp\Data\NextAction;
use App\Mcp\Data\ToolResult;
use App\Mcp\Enums\DiscoveryProfile;
use App\Mcp\Support\Continuation;
use App\Mcp\Support\ContinuationCodec;
use App\Mcp\Support\ToolArguments;
use App\Support\Assign\AssigneeName;
use App\Support\IdListPage;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

/**
 * assignees_list: the actors of one type work may be given to, in id order, after an id and at most 100 at a time.
 */
#[IsReadOnly]
#[Name('assignees_list')]
#[VisibleToProfiles(DiscoveryProfile::Agent)]
#[Description('The agents or users work may be given to, in id order: give type, and after_id and limit (1 to 100, 20 unless given), or type and the continuation a result gave. There is no page number.')]
final class AssigneesListTool extends JournalReadTool
{
    private const int DEFAULT_LIMIT = 20;

    public function __construct(
        private readonly AssigneeRepository $assignees,
        private readonly ContinuationCodec $continuations,
        private readonly ActorTypes $actorTypes,
    ) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'type' => $schema->string()->enum(
                $this->actorTypes->requestTypes(),
            )->required(),
            'after_id' => $this->optionalRecordIdArgument($schema),
            'limit' => $this->wholeNumberArgument($schema, IdListPage::LARGEST_LIMIT),
            'continuation' => $schema->string(),
        ];
    }

    protected function read(ToolArguments $arguments): ToolResult
    {
        $type = $arguments->oneOf('type', $this->actorTypes->requestTypes());
        $cursor = $arguments->continuation();

        $filters = $this->filters($cursor, $arguments, $type);

        $assigneePage = $this->assignees->eligible(
            $type,
            new IdListPage($filters['after_id'], $filters['limit']),
        );

        $nextActions = $this->nextActions($assigneePage, $type, $filters);

        return ToolResult::succeeded([
            'type' => $type,
            'assignees' => array_map(fn (AssigneeName $assignee) => $assignee->listing(), $assigneePage->items),
        ], $nextActions);
    }

    /**
     * @param  CursorPage<AssigneeName>  $page
     * @param  array<string, mixed>  $filters
     * @return array{}|array{NextAction}
     */
    private function nextActions(CursorPage $page, string $type, array $filters): array
    {
        if ($page->nextAfterId === null) {
            return [];
        }

        return [new NextAction($this->name(), [
            'type' => $type,
            'continuation' => $this->continuations->issue(
                new Continuation(
                    $this->name(),
                    $type,
                    ['after_id' => $page->nextAfterId, 'limit' => $filters['limit']],
                    0,
                ),
            ),
        ])];
    }

    /**
     * @return array<string, mixed>
     */
    private function filters(string|null $cursor, ToolArguments $arguments, string $type): array
    {
        if ($cursor === null) {
            return [
                'after_id' => $arguments->optionalText('after_id'),
                'limit' => $arguments->positiveIntegerOr('limit', self::DEFAULT_LIMIT, IdListPage::LARGEST_LIMIT),
            ];
        }

        return $this->continuations->open($cursor, $this->name(), $type)->filters;
    }
}
