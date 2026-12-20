<?php

declare(strict_types=1);

namespace Domain\Secrets\Data;

use App\Engine\Data\JournalData;
use App\Http\Attributes\DataResolver;
use Domain\Secrets\Http\Resolvers\SecretChoicesResolver;
use Inertia\OptionalProp;
use Inertia\ProvidesInertiaProperties;
use Inertia\RenderContext;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The secrets the viewer can put in a message, read only when the list opens.
 */
#[TypeScript]
final class SecretChoicesPropsData extends JournalData implements ProvidesInertiaProperties
{
    /**
     * @var list<SecretChoiceData>
     */
    #[DataCollectionOf(SecretChoiceData::class)]
    #[DataResolver(SecretChoicesResolver::class)]
    public OptionalProp|array $secretChoices;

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
