<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Drivers\Accounts\Resources\AccountResource;
use App\Engine\Drivers\Casts\DriverKeyTransformer;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Publishing\Resources\AgentPublicationResource;
use App\Engine\Sessions\Resources\DriverRunResource;
use App\Http\Pages\Contracts\ActionNotice;
use Domain\Core\Agents\Enums\SubagentType;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * An agent as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class AgentResource extends JournalResource implements ActionNotice
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  int  $number
     * @param  string  $name
     * @param  class-string<Driver>  $driver
     * @param  DriverModel  $model
     * @param  string  $accountId
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  DriverEffort  $effort
     * @param  Option<string>  $parentId
     * @param  Option<SubagentType>  $subagentType
     * @param  Option<string>  $originSubject
     * @param  Option<string>  $nativeKey
     * @param  Option<AccountResource>  $account
     * @param  Collection<int, AgentResource>  $children
     * @param  Collection<int, DriverRunResource>  $openRuns
     * @param  Option<AgentResource>  $parent
     * @param  Option<AgentPublicationResource>  $publication
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $name,
        #[WithTransformer(DriverKeyTransformer::class)]
        public readonly string $driver,
        public readonly DriverModel $model,
        public readonly string $accountId,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly DriverEffort $effort,
        public readonly Option $parentId = new None(),
        public readonly Option $subagentType = new None(),
        public readonly Option $originSubject = new None(),
        public readonly Option $nativeKey = new None(),
        public readonly Option $account = new None(),
        #[DataCollectionOf(AgentResource::class)]
        public readonly Collection $children = new Collection(),
        #[DataCollectionOf(DriverRunResource::class)]
        public readonly Collection $openRuns = new Collection(),
        public readonly Option $parent = new None(),
        public readonly Option $publication = new None(),
        public readonly bool $isNative = false,
    ) {}

    /**
     * The notice that says the agent is saved.
     */
    #[Override]
    public function actionNotice(): string
    {
        return __('agents.resource.action_notice', ['name' => $this->name]);
    }
}
