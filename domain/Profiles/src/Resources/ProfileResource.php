<?php

declare(strict_types=1);

namespace Domain\Profiles\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\ActionNotice;
use Domain\Core\Actors\Resources\ActorResource;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Data\ProfileRequirementData;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A profile as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ProfileResource extends JournalResource implements ActionNotice
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  int  $number
     * @param  string  $name
     * @param  AccountProvider  $program
     * @param  string  $model
     * @param  string  $brief
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  bool  $isMainAgent
     * @param  ProfileAccessData  $access
     * @param  list<ProfileRequirementData>  $requirements
     * @param  string  $effort
     * @param  list<string>  $excludedInstructions
     * @param  Option<string>  $key
     * @param  Option<string>  $textDigest
     * @param  Option<string>  $textActorId
     * @param  Collection<int, AgentProfileResource>  $agents
     * @param  Option<ActorResource>  $textActor
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $name,
        public readonly AccountProvider $program,
        public readonly string $model,
        public readonly string $brief,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly bool $isMainAgent,
        public readonly ProfileAccessData $access,
        #[DataCollectionOf(ProfileRequirementData::class)]
        public readonly array $requirements,
        public readonly string $effort,
        public readonly array $excludedInstructions,
        public readonly Option $key = new None(),
        public readonly Option $textDigest = new None(),
        public readonly Option $textActorId = new None(),
        #[DataCollectionOf(AgentProfileResource::class)]
        public readonly Collection $agents = new Collection(),
        public readonly Option $textActor = new None(),
    ) {}

    /**
     * The notice that says the profile is saved.
     */
    #[Override]
    public function actionNotice(): string
    {
        return __('profiles.resource.action_notice', ['number' => $this->number]);
    }
}
