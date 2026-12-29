<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Data\ReaderStateData;
use App\Http\Enums\StateTone;
use Domain\Artifacts\Models\Artifact;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Data\RecordCardValueData;
use Domain\Chat\Enums\RecordCardStatus;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The card of an artifact: the word Artifact, its title, its type and its newest version.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
final class ArtifactCardData extends RecordCardData
{
    /**
     * The card of the artifact; one without a version yet shows none.
     */
    public static function fromArtifact(Artifact $artifact): RecordCardData
    {
        $badge = ReaderStateData::from([
            'label' => $artifact->type->label(),
            'tone' => StateTone::Quiet,
        ]);

        $card = new self(
            __('artifacts.card.label'),
            $artifact->title,
            Icon::Layers,
            $badge,
            RecordCardStatus::Open,
            route('artifacts.show', $artifact->id),
        );

        if ($artifact->version === 0) {
            return $card;
        }

        $version = __('artifacts.card.version', ['version' => $artifact->version]);

        return $card->withValue(RecordCardValueData::text($version));
    }
}
