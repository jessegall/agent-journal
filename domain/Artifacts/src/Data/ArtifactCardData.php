<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Data\ReaderStateData;
use App\Http\Enums\StateTone;
use Domain\Artifacts\Models\Artifact;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Data\RecordCardValueData;
use Domain\Chat\Enums\RecordCardStatus;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The card of an artifact: the word Artifact, its title, its type and its newest version, with small previews of its
 * screens under it once it has a version.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
final class ArtifactCardData extends RecordCardData
{
    /**
     * The component that draws the previews, by its path from the domain's resources/js folder.
     */
    private const string BODY = 'exports/ArtifactCardBody';

    /**
     * @param  string  $label
     * @param  string  $title
     * @param  ReaderStateData  $badge
     * @param  string  $href
     * @param  string  $artifactId
     * @param  PageComponentData|Optional  $body
     */
    public function __construct(
        string $label,
        string $title,
        ReaderStateData $badge,
        string $href,
        public readonly string $artifactId,
        PageComponentData|Optional $body,
    ) {
        parent::__construct($label, $title, Icon::Layers, $badge, RecordCardStatus::Open, $href, $body);
    }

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
            $badge,
            route('artifacts.show', $artifact->id),
            $artifact->id,
            self::bodyOf($artifact),
        );

        if ($artifact->version === 0) {
            return $card;
        }

        $version = __('artifacts.card.version', ['version' => $artifact->version]);

        return $card->withValue(RecordCardValueData::text($version));
    }

    /**
     * The body of the card, left out before the first version.
     */
    private static function bodyOf(Artifact $artifact): Optional|PageComponentData
    {
        if ($artifact->version === 0) {
            return new Optional();
        }

        return PageComponentData::ofPage(self::class, self::BODY);
    }
}
