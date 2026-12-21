<?php

declare(strict_types=1);

namespace Domain\Skills\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\ActionNotice;
use App\Http\Pages\Contracts\CreatedAddress;
use App\Http\Pages\Contracts\CreatedNotice;
use Domain\Skills\Models\SkillRevision;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A skill as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class SkillResource extends JournalResource implements ActionNotice, CreatedAddress, CreatedNotice
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  Option<string>  $textActorId
     * @param  Option<string>  $drafterId
     * @param  int  $number
     * @param  string  $name
     * @param  string  $description
     * @param  string  $body
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  bool  $isRequired
     * @param  Option<string>  $textDigest
     * @param  string  $folderName
     * @param  int  $textVersion
     * @param  Option<string>  $shippedKey
     * @param  Option<string>  $shippedDigest
     * @param  Collection<int, SkillRevisionResource>  $revisions
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly Option $textActorId,
        public readonly Option $drafterId,
        public readonly int $number,
        public readonly string $name,
        public readonly string $description,
        public readonly string $body,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly bool $isRequired,
        public readonly Option $textDigest,
        public readonly string $folderName,
        public readonly int $textVersion,
        public readonly Option $shippedKey,
        public readonly Option $shippedDigest,
        #[RelatedResourceOf(SkillRevision::class)]
        #[DataCollectionOf(SkillRevisionResource::class)]
        public readonly Collection $revisions,
    ) {}

    /**
     * The notice that says whether the skill is now required.
     */
    #[Override]
    public function actionNotice(): string
    {
        $setting = $this->isRequired ? 'required' : 'optional';

        return __('skills.resource.action_notice', [
            'name' => $this->name,
            'setting' => $setting,
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function createdAddress(): string
    {
        return route('skills.show', $this->id);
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
