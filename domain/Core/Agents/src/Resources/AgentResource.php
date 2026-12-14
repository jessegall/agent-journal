<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Drivers\Casts\DriverKeyTransformer;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Http\Pages\Contracts\ActionNotice;
use Override;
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
