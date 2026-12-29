<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages;

use App\Http\Attributes\DataResolver;
use App\Http\Data\ShippedPartData;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Profiles\Http\Layouts\ProfileShowPageLayout;
use Domain\Profiles\Http\Requests\ProfileShowRequest;
use Domain\Profiles\Http\Resolvers\ProfileOriginalsResolver;
use Inertia\OptionalProp;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One profile beside the list, without a panel open.
 */
#[TypeScript]
#[Route('/profiles/{profile}', 'profiles.show')]
#[PageRequest(ProfileShowRequest::class)]
final class ProfileShowPage extends ProfileShowPageLayout
{
    /**
     * The changed parts of a shipped profile beside the original, read when a user asks to see it.
     *
     * @var OptionalProp|list<ShippedPartData>
     */
    #[DataCollectionOf(ShippedPartData::class)]
    #[DataResolver(ProfileOriginalsResolver::class)]
    public OptionalProp|array $originals;
}
