<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Actors\CurrentActor;
use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Integrations\Commands\AllowIntegrationChange\AllowIntegrationChangeCommand;
use Domain\Integrations\Commands\RefuseIntegrationChange\RefuseIntegrationChangeCommand;
use Domain\Integrations\Enums\IntegrationChangeStatus;
use Domain\Integrations\Models\IntegrationChange;
use Illuminate\Container\Container;

/**
 * What the owner of the integration can do with a prepared change, built from the model.
 */
final class IntegrationChangeActionsData extends RecordActionsData
{
    /**
     * Allowing it once and refusing it, while it waits and for the owner only.
     */
    public static function fromIntegrationChange(IntegrationChange $integrationChange): self
    {
        if (! self::isDecidable($integrationChange)) {
            return self::of([]);
        }

        $allow = PageActionData::ofCommand(
            __('integrations.change.allow'),
            AllowIntegrationChangeCommand::class,
            $integrationChange->id,
        );

        $refuse = PageActionData::ofCommand(
            __('integrations.change.refuse'),
            RefuseIntegrationChangeCommand::class,
            $integrationChange->id,
        );

        return self::of([$allow, $refuse]);
    }

    /**
     * Whether the change still waits and the viewer is the one who decides it.
     */
    private static function isDecidable(IntegrationChange $change): bool
    {
        $viewer = Container::getInstance()->make(CurrentActor::class)->actor();

        return $change->currentStatus()->is(IntegrationChangeStatus::Waiting)
            && $change->getAccount()->isOwnedBy($viewer);
    }
}
