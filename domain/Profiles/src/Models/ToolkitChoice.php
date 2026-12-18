<?php

declare(strict_types=1);

namespace Domain\Profiles\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use Domain\Profiles\Dto\SelectionReview;
use Domain\Profiles\Models\Concerns\Api\ToolkitChoiceRelationApi;
use Domain\Profiles\Resources\ToolkitChoiceResource;
use Domain\Toolkits\Data\ToolkitManifestData;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * One Save of a profile's choice, kept as it was: the profile's name then, the frozen manifest, its digest, who saved
 * it and the choice it restored, if any.
 *
 * @property string $id
 * @property string $toolkit_selection_id
 * @property int $number
 * @property string $profile_name
 * @property ToolkitManifestData $manifest
 * @property string $digest
 * @property string $actor_id
 * @property-read ClearableOption<int> $restored_from
 * @property-write int|Option<int> $restored_from
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ToolkitSelection $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> containingToolkitNamed(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 *
 * @mixin \Eloquent
 */
#[Table('toolkit_choices')]
final class ToolkitChoice extends ChildModel
{
    use BelongsToOneActor;
    use MatchesNumber;
    use ToolkitChoiceRelationApi;

    /**
     * @column manifest \Domain\Toolkits\Data\ToolkitManifestData
     * @column restored_from \App\Engine\Options\ClearableOption<int>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'manifest' => ToolkitManifestData::class,
            'restored_from' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Made only by its selection, as the choice of the selection's current version.
     */
    public static function create(ToolkitSelection $selection, Actor $actor, SelectionReview $review): self
    {
        $choice = new self();

        $choice->setActor($actor);

        $choice->setToolkitSelection($selection);

        $choice->number = $selection->version;

        $choice->fillColumnsFrom($review, 'manifest', 'profileName');

        $choice->digest = $review->manifest->digest;

        $choice->restored_from = Option::fromValue($review->restoreVersion)->filter(
            static fn (int $number): bool => $number > 0,
        );

        $choice->save();

        return $choice;
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<ToolkitSelection, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(ToolkitSelection::class, 'toolkit_selection_id');
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ToolkitChoiceResource
    {
        return ToolkitChoiceResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the choices with a chosen toolkit whose name holds the words.
     *
     * @param  Builder<self>  $query
     * @param  string  $words
     */
    #[Scope]
    protected function containingToolkitNamed(Builder $query, string $words): void
    {
        $query->whereRaw(
            <<<'SQL'
                exists (
                    select 1 from jsonb_array_elements(manifest->'entries') as entry
                    where manifest->'chosen' @> jsonb_build_array(entry->'reference') and entry->>'name' ilike ?
                )
                SQL,
            [
                "%{$words}%",
            ],
        );
    }
}
