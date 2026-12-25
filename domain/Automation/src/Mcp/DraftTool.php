<?php

declare(strict_types=1);

namespace Domain\Automation\Mcp;

use App\Mcp\CommandTool;
use Domain\Automation\Resources\AutomationDraftResource;
use Override;

/**
 * A tool that works on drafts and answers with what is left of the draft.
 */
abstract class DraftTool extends CommandTool
{
    public function __construct(
        protected readonly AutomationToolAccess $access,
        protected readonly DraftToolSchema $fields,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function outputOf(mixed $result): mixed
    {
        if ($result instanceof AutomationDraftResource) {
            return $this->fields->receiptOf($result);
        }

        return parent::outputOf($result);
    }
}
