<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Requests;

use App\Http\Requests\TabRequest;
use Domain\Artifacts\Data\ArtifactPreviewsPropsData;
use Domain\Artifacts\Support\ArtifactLimits;
use Illuminate\Container\Attributes\Scoped;

/**
 * The request of a browser tab for the previews of its open artifact cards.
 */
#[Scoped]
final class ArtifactPreviewsRequest extends TabRequest
{
    /**
     * The keys of the previews requested, each the id of an artifact and the number of the first screen.
     *
     * @return list<string>
     */
    public function previewKeys(): array
    {
        $keys = array_keys($this->requestedWithin(ArtifactPreviewsPropsData::PREVIEWS));

        return array_slice($keys, 0, ArtifactLimits::PREVIEW_CARD_LIMIT);
    }
}
