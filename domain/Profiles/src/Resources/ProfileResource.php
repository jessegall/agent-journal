<?php

declare(strict_types=1);

namespace Domain\Profiles\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\ActionNotice;
use Domain\Profiles\Contracts\ProfileContract;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Data\ProfileRequirementData;
use Domain\Profiles\Models\AddressRequest;
use Domain\Profiles\Models\AgentProfile;
use Domain\Profiles\Models\Profile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A profile as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ProfileResource extends JournalResource implements ActionNotice, ProfileContract
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  Option<string>  $textActorId
     * @param  Option<string>  $toolkitImageId
     * @param  int  $number
     * @param  string  $name
     * @param  AccountProvider  $driver
     * @param  string  $model
     * @param  string  $brief
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  bool  $isMainAgent
     * @param  ProfileAccessData  $access
     * @param  list<ProfileRequirementData>  $requirements
     * @param  Option<string>  $key
     * @param  Option<string>  $textDigest
     * @param  string  $effort
     * @param  list<string>  $excludedInstructions
     * @param  Option<Collection<int, AgentProfileResource>>  $agents
     * @param  Option<Collection<int, AddressRequestResource>>  $waitingAddressRequests
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly Option $textActorId,
        public readonly Option $toolkitImageId,
        public readonly int $number,
        public readonly string $name,
        public readonly AccountProvider $driver,
        public readonly string $model,
        public readonly string $brief,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly bool $isMainAgent,
        public readonly ProfileAccessData $access,
        #[DataCollectionOf(ProfileRequirementData::class)]
        public readonly array $requirements,
        public readonly Option $key,
        public readonly Option $textDigest,
        public readonly string $effort,
        public readonly array $excludedInstructions,
        #[RelatedResourceOf(AgentProfile::class)]
        public readonly Option $agents,
        #[RelatedResourceOf(AddressRequest::class)]
        public readonly Option $waitingAddressRequests,
    ) {}

    /**
     * The notice that says the profile is saved.
     */
    #[Override]
    public function actionNotice(): string
    {
        return __('profiles.resource.action_notice', ['number' => $this->number]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addressLabels(): array
    {
        return $this->access->addressLabels();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function grantsOf(string $key): array
    {
        return $this->access->chosenOf($key);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function grantedValues(string $key, string $journalTool): array
    {
        return $this->access->grantedValues($key, $journalTool);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function journalDispatchRefusal(): Option
    {
        return $this->access->dispatchRefusal(false);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function writesFiles(): bool
    {
        return $this->access->writesFiles();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isShippedDefault(): bool
    {
        return $this->name === Profile::DEFAULT_NAME;
    }
}
