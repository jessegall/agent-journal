<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Http\Attributes\DataResolver;
use Domain\Chat\Http\Resolvers\ComposerResolver;
use Inertia\ProvidesInertiaProperties;
use Inertia\RenderContext;
use Override;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the message field needs, shared with every page that may show one.
 */
#[TypeScript]
final class ComposerPropsData extends JournalData implements ProvidesInertiaProperties
{
    #[DataResolver(ComposerResolver::class)]
    public ClosureLazy|ComposerData $composer;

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
