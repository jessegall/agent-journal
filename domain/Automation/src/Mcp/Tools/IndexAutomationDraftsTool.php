<?php

declare(strict_types=1);

namespace Domain\Automation\Mcp\Tools;

use App\Engine\Options\Option;
use App\Mcp\IndexTool;
use Domain\Automation\Mcp\AutomationToolAccess;
use Domain\Automation\Mcp\AutomationToolFields;
use Domain\Automation\Mcp\DraftListFilter;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Support\DraftGapFinder;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Lists the drafts in the chat of the agent or in another chat of its user, with what is known of each.
 *
 * @extends IndexTool<AutomationDraft>
 */
#[Name('automation_drafts_index')]
#[Description('automation.mcp.tools.draft_index.description')]
final class IndexAutomationDraftsTool extends IndexTool
{
    protected bool $isNumbered = false;

    public function __construct(private readonly AutomationToolAccess $access, private readonly DraftGapFinder $gaps) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function arguments(JsonSchema $schema): array
    {
        return ['chat' => AutomationToolFields::chat($schema)];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function query(Request $request): Builder
    {
        $home = $this->access->readableHome(Option::fromValue($request->string('chat')->toString()));

        return $this->access->draftsIn($home)->latest('updated_at')->latest('id');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function itemOf(Model $record): array
    {
        $isReadable = $this->access->mayReadDraft($record);

        return [
            'makerId' => $record->actor_id,
            'version' => $record->version,
            'fields' => $isReadable ? $record->fields : [],
            'left' => $this->gaps->in($record->definition(), $record->homeReference()),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function filterType(): string
    {
        return DraftListFilter::class;
    }
}
