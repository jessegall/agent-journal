<?php

declare(strict_types=1);

namespace Domain\Skills\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\ActionNotice;
use App\Http\Pages\Contracts\CreatedNotice;
use Domain\Core\Actors\Resources\ActorResource;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A skill as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class SkillResource extends JournalResource implements ActionNotice, CreatedNotice
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  int  $number
     * @param  string  $name
     * @param  string  $description
     * @param  string  $body
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  bool  $isRequired
     * @param  string  $folderName
     * @param  Option<string>  $textDigest
     * @param  Option<string>  $textActorId
     * @param  Collection<int, SkillReaderResource>  $readers
     * @param  Option<ActorResource>  $textActor
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $name,
        public readonly string $description,
        public readonly string $body,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly bool $isRequired,
        public readonly string $folderName,
        public readonly Option $textDigest = new None(),
        public readonly Option $textActorId = new None(),
        #[DataCollectionOf(SkillReaderResource::class)]
        public readonly Collection $readers = new Collection(),
        public readonly Option $textActor = new None(),
    ) {}

    /**
     * The notice that says whether the skill is now required.
     */
    #[Override]
    public function actionNotice(): string
    {
        $setting = $this->isRequired ? 'required' : 'optional';

        return __('skills.resource.action_notice', ['name' => $this->name, 'setting' => $setting]);
    }

    /**
     * What the user reads once the skill is created.
     */
    #[Override]
    public function createdNotice(): string
    {
        return __('skills.resource.created_notice');
    }
}
