<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Data\JournalData;
use App\Http\Attributes\DataResolver;
use Domain\Artifacts\Http\Data\ArtifactPreviewPageData;
use Domain\Artifacts\Http\Resolvers\ArtifactPreviewsResolver;
use Inertia\OptionalProp;
use Inertia\ProvidesInertiaProperties;
use Inertia\RenderContext;
use Override;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The previews of the open artifact cards of a tab, shared with every page but read only when a page requests them.
 */
#[TypeScript]
final class ArtifactPreviewsPropsData extends JournalData implements ProvidesInertiaProperties
{
    /**
     * The name of the prop with the previews, by the id of the artifact and the number of the first screen.
     */
    public const string PREVIEWS = 'artifactPreviews';

    /**
     * The screens each open card shows; null for an artifact that is gone or may not be read.
     *
     * @var OptionalProp|array<string, ArtifactPreviewPageData|null>
     */
    #[DataResolver(ArtifactPreviewsResolver::class)]
    #[LiteralTypeScriptType('Record<string, ArtifactPreviewPageData | null>')]
    public OptionalProp|array $artifactPreviews;

    /**
     * The props as the page shares them, each property a top-level prop of its own.
     *
     * @param  RenderContext  $context
     * @return array<string, mixed>
     */
    #[Override]
    public function toInertiaProperties(RenderContext $context): array
    {
        return $this->toArray();
    }
}
