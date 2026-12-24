<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An action on the page of an integration.
 */
#[TypeScript]
final class IntegrationActionLineData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  string  $request  its method and path
     * @param  string  $permission  whether it runs at once or asks the owner
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $request,
        public readonly string $permission,
    ) {}

    /**
     * The action as its integration offers it.
     */
    public static function fromIntegrationAction(IntegrationActionData $action): self
    {
        $permission = $action->isRead ? 'at_once' : 'asks_you';

        return new self(
            $action->key,
            $action->label,
            $action->request(),
            __("integrations.proposal_review.{$permission}"),
        );
    }
}
