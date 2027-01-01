<?php

declare(strict_types=1);

namespace Domain\Toolkits\Models;

use App\Engine\Domains\ChildModel;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Options\ClearableOption;
use Domain\Toolkits\Data\EntryDefinitionData;
use Domain\Toolkits\Data\FrozenEntryData;
use Domain\Toolkits\Dto\EntryReview;
use Domain\Toolkits\Models\Concerns\Api\ToolkitRevisionRelationApi;
use Domain\Toolkits\Resources\ToolkitRevisionResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * One revision of a catalogue entry, kept as it was: its name, its definition, the digest of that definition and the
 * keys it reached, so an older choice is built again exactly.
 *
 * @property string $id
 * @property string $toolkit_entry_id
 * @property int $number
 * @property string $name
 * @property EntryDefinitionData $definition
 * @property string $digest
 * @property list<string> $reachable_keys
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $actor_id
 * @property-read ToolkitEntry $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 *
 * @mixin \Eloquent
 */
#[Table('toolkit_revisions')]
final class ToolkitRevision extends ChildModel
{
    use MatchesNumber;
    use ToolkitRevisionRelationApi;

    /**
     * @column definition \Domain\Toolkits\Data\EntryDefinitionData
     * @column reachable_keys list<string>
     * @column actor_id \App\Engine\Options\ClearableOption<string>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'definition' => EntryDefinitionData::class,
            'reachable_keys' => 'array',
            'actor_id' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Made only by its entry, as the revision of the entry's current version.
     */
    public static function create(ToolkitEntry $entry, EntryReview $review): self
    {
        $revision = new self();

        $revision->setToolkitEntry($entry);

        $revision->number = $entry->version;
        $revision->name = $entry->name;
        $revision->definition = $entry->definition;
        $revision->digest = $review->digest;
        $revision->reachable_keys = $review->reachableKeys;
        $revision->actor_id = $review->authorActorId;

        $revision->save();

        $entry->unsetRelation('latestRevision');

        return $revision;
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<ToolkitEntry, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(ToolkitEntry::class, 'toolkit_entry_id');
    }

    // ----------[ Getters ]----------

    /**
     * The revision as a manifest keeps it, with the key and origin of its entry.
     */
    public function frozen(ToolkitEntry $entry): FrozenEntryData
    {
        return FrozenEntryData::from([
            'reference' => [
                'key' => $entry->key,
                'version' => $this->number,
            ],
            'name' => $this->name,
            'origin' => $entry->origin,
            'definition' => $this->definition,
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ToolkitRevisionResource
    {
        return ToolkitRevisionResource::from($this);
    }
}
