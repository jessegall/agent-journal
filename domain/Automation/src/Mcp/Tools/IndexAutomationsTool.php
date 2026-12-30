<?php

declare(strict_types=1);

namespace Domain\Automation\Mcp\Tools;

use App\Engine\Options\Option;
use App\Mcp\IndexTool;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Mcp\AutomationListFilter;
use Domain\Automation\Mcp\AutomationToolAccess;
use Domain\Automation\Mcp\AutomationToolSchema;
use Domain\Automation\Models\Automation;
use Domain\Automation\Support\ActionRegistry;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Lists automations in the verified home or another chat of the user.
 *
 * @extends IndexTool<Automation>
 */
#[Name('automations_index')]
#[Description('automation.mcp.tools.index.description')]
final class IndexAutomationsTool extends IndexTool
{
    public function __construct(
        private readonly AutomationToolAccess $access,
        private readonly ActionRegistry $actions,
    ) {}

    #[Override]
    protected function arguments(JsonSchema $schema): array
    {
        return [
            'chat' => AutomationToolSchema::chat($schema),
            'place' => $schema->string()->description(__('automation.mcp.place')),
        ];
    }

    #[Override]
    protected function query(Request $request): Builder
    {
        $chat = Option::fromValue($request->string('chat')->toString());
        $place = Option::fromValue($request->string('place')->toString());
        $home = $this->access->readableHome($chat, $place);

        return $this->access->automationsIn($home)->newestNumberFirst();
    }

    #[Override]
    protected function itemOf(Model $record): array
    {
        $reach = $record->reach($this->actions);
        $isReadable = $this->access->mayReadReach($reach);
        $title = $record->title;
        $nextAt = $record->next_at->filter(static fn (): bool => $isReadable);

        if (! $isReadable) {
            $title = __('automation.restricted');
        }

        return [
            'title' => $title,
            'makerId' => $record->actor_id,
            'version' => $record->version,
            'status' => $record->status->value,
            'nextAt' => $nextAt->getOrElse(null),
            'needsYou' => $record->status->is(AutomationStatus::NeedsYou),
        ];
    }

    #[Override]
    protected function filterType(): string
    {
        return AutomationListFilter::class;
    }
}
