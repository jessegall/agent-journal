<?php

declare(strict_types=1);

namespace Domain\Profiles\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Dto\AgentChoice;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\ActionNotice;
use Domain\Profiles\Contracts\ProfileContract;
use Domain\Profiles\Data\DriverChoiceData;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Data\ProfileRequirementData;
use Domain\Profiles\Models\AddressRequest;
use Domain\Profiles\Models\AgentProfile;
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
     * @param  string  $brief
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  bool  $isMainAgent
     * @param  ProfileAccessData  $access
     * @param  list<ProfileRequirementData>  $requirements
     * @param  Option<string>  $key
     * @param  Option<string>  $textDigest
     * @param  list<string>  $excludedInstructions
     * @param  array<array-key, mixed>  $shippedDigests
     * @param  array<array-key, mixed>  $offeredDigests
     * @param  array<array-key, mixed>  $changedParts
     * @param  array<array-key, mixed>  $replacedParts
     * @param  Option<string>  $removedAt
     * @param  list<DriverChoiceData>  $choices
     * @param  Option<string>  $description
     * @param  list<string>  $skillIds
     * @param  string  $effort
     * @param  string  $model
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
        public readonly string $brief,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly bool $isMainAgent,
        public readonly ProfileAccessData $access,
        #[DataCollectionOf(ProfileRequirementData::class)]
        public readonly array $requirements,
        public readonly Option $key,
        public readonly Option $textDigest,
        public readonly array $excludedInstructions,
        public readonly array $shippedDigests,
        public readonly array $offeredDigests,
        public readonly array $changedParts,
        public readonly array $replacedParts,
        public readonly Option $removedAt,
        public readonly array $choices,
        public readonly Option $description,
        public readonly array $skillIds,
        public readonly string $effort,
        public readonly string $model,
        #[RelatedResourceOf(AgentProfile::class)]
        public readonly Option $agents,
        #[RelatedResourceOf(AddressRequest::class)]
        public readonly Option $waitingAddressRequests,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function agentChoice(): AgentChoice
    {
        $providers = app(AccountProviderRegistry::class);

        $others = array_filter(
            $this->choices,
            fn (DriverChoiceData $one): bool => $one->driver !== $this->driver->key(),
        );

        return new AgentChoice($this->driver, $this->model, $this->effort, array_values(array_map(
            static fn (DriverChoiceData $one): AgentChoice => new AgentChoice(
                $providers->of($one->driver),
                $one->model,
                $one->effort,
            ),
            $others,
        )));
    }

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
     * What a user chose of the grant with the key; empty when nothing was chosen.
     *
     * @param  string  $key
     * @return list<string>
     */
    public function grantsOf(string $key): array
    {
        return $this->access->chosenOf($key);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function writesFiles(): bool
    {
        return $this->access->writesFiles();
    }
}
