<?php

declare(strict_types=1);

namespace Domain\Profiles\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Http\Pages\Contracts\ActionNotice;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Data\ProfileRequirementData;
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
     * @param  string  $effort
     * @param  string  $brief
     * @param  ProfileAccessData  $access
     * @param  list<ProfileRequirementData>  $requirements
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
        public readonly string $effort,
        public readonly string $brief,
        public readonly ProfileAccessData $access,
        #[DataCollectionOf(ProfileRequirementData::class)]
        public readonly array $requirements,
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
