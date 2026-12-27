<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Data\ReaderStateData;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Data\RecordCardValueData;
use Domain\Chat\Enums\RecordCardStatus;
use Domain\Integrations\Enums\IntegrationChangeStatus;
use Domain\Integrations\Models\IntegrationChange;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The card of a prepared change: the service, exactly what it sends, and the buttons that
 * decide it.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
final class IntegrationChangeCardData extends RecordCardData
{
    /**
     * The component that draws what is sent under the title, by its path from the domain's resources/js folder.
     */
    private const string BODY = 'exports/ChangeCardBody';

    public function __construct(
        string $label,
        string $title,
        ReaderStateData $badge,
        RecordCardStatus $status,
        string $href,
        public readonly IntegrationChangeDecisionData $decision,
    ) {
        $body = PageComponentData::ofPage(self::class, self::BODY);

        parent::__construct($label, $title, Icon::Connections, $badge, $status, $href, $body);
    }

    /**
     * The card of the change: that it waits for the viewer, or how far it is, and its status as the state of its icon.
     */
    public static function fromIntegrationChange(IntegrationChange $integrationChange): self
    {
        $current = $integrationChange->currentStatus();

        $badge = ReaderStateData::from([
            'label' => $current->label(),
            'tone' => $current->tone(),
        ]);

        $status = match (true) {
            $current->isEnded() => RecordCardStatus::Ended,
            $current->is(IntegrationChangeStatus::Waiting) => RecordCardStatus::Waiting,
            default => RecordCardStatus::Open,
        };

        $card = new self(
            $integrationChange->getAccount()->service_name,
            $integrationChange->title,
            $badge,
            $status,
            route('integrations.changes.show', $integrationChange->id),
            IntegrationChangeDecisionData::from($integrationChange),
        );

        if ($status->is(RecordCardStatus::Waiting)) {
            $value = RecordCardValueData::waitsForViewer();
        } else {
            $value = RecordCardValueData::text($current->label());
        }

        return $card->withValue($value)->withIconStatus($current->iconStatus());
    }
}
