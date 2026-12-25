<?php

declare(strict_types=1);

namespace Domain\Tags\Data;

use App\Engine\Data\JournalData;
use App\Http\Attributes\DataResolver;
use Domain\Tags\Http\Resolvers\TagChoicesResolver;
use Inertia\OptionalProp;
use Inertia\ProvidesInertiaProperties;
use Inertia\RenderContext;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The tags the viewer can put on a record, read only when the list opens.
 */
#[TypeScript]
final class TagChoicesPropsData extends JournalData implements ProvidesInertiaProperties
{
    /**
     * @var list<TagChoiceData>
     */
    #[DataCollectionOf(TagChoiceData::class)]
    #[DataResolver(TagChoicesResolver::class)]
    public OptionalProp|array $tagChoices;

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
