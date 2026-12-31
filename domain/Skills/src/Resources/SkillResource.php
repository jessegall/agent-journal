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
use Domain\Skills\Contracts\SkillContract;
use Domain\Skills\Models\SkillRevision;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A skill as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class SkillResource extends JournalResource implements ActionNotice, CreatedAddress, CreatedNotice, SkillContract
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
     * @param  array<array-key, mixed>  $shippedDigests
     * @param  array<array-key, mixed>  $offeredDigests
     * @param  array<array-key, mixed>  $changedParts
     * @param  array<array-key, mixed>  $replacedParts
     * @param  Option<string>  $removedAt
     * @param  list<array<string, mixed>>  $triggers
     * @param  int  $triggerVersion
     * @param  Option<Collection<int, SkillRevisionResource>>  $revisions
     * @param  Option<string>  $shippedDigest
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
        public readonly array $shippedDigests,
        public readonly array $offeredDigests,
        public readonly array $changedParts,
        public readonly array $replacedParts,
        public readonly Option $removedAt,
        public readonly array $triggers,
        public readonly int $triggerVersion,
        #[RelatedResourceOf(SkillRevision::class)]
        public readonly Option $revisions,
        public readonly Option $shippedDigest,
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
