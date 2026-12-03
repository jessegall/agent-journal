<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\NewChat;

use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\Resolvers\DefaultProfileResolver;
use App\Http\Pages\Resolvers\StartableProfilesResolver;
use App\Profiles\Resources\ProfileResource;
use App\Projects\Data\ProjectChoiceData;
use App\Http\Pages\Projects\Resolvers\ProjectChoicesResolver;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The New chat page: the profiles a new chat's agent can start on, and the one selected until the owner picks another.
 */
#[TypeScript]
final class NewChatPage extends Data
{
    /**
     * @param  Collection<int, ProfileResource>  $profiles
     * @param  list<ProjectChoiceData>  $projectChoices
     */
    public function __construct(
        #[DataCollectionOf(ProfileResource::class), Resolver(StartableProfilesResolver::class)]
        public readonly Collection $profiles,
        #[Resolver(DefaultProfileResolver::class)]
        public readonly string $selectedProfileKey,
        #[DataCollectionOf(ProjectChoiceData::class), Resolver(ProjectChoicesResolver::class)]
        public readonly array $projectChoices,
        #[Resolver(SelectedStartProjectResolver::class)]
        public readonly string|null $selectedProjectId,
    ) {}
}
