<?php

declare(strict_types=1);

namespace Domain\Toolkits\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use Domain\Toolkits\Models\Concerns\Api\ToolkitImageChoiceRelationApi;
use Domain\Toolkits\Resources\ToolkitImageChoiceResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * The image an agent was started on, in place of the one its profile picked.
 *
 * @property string $id
 * @property string $toolkit_image_id
 * @property string $actor_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ToolkitImage $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('toolkit_image_choices')]
final class ToolkitImageChoice extends ChildModel
{
    use BelongsToOneActor;
    use ToolkitImageChoiceRelationApi;

    // ----------[ Constructors ]----------

    /**
     * Made only by its image, when it is chosen for the agent.
     */
    public static function create(ToolkitImage $image, Actor $agent): self
    {
        $choice = new self();

        $choice->setActor($agent);
        $choice->setToolkitImage($image);

        $choice->save();

        return $choice;
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<ToolkitImage, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(ToolkitImage::class, 'toolkit_image_id');
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ToolkitImageChoiceResource
    {
        return ToolkitImageChoiceResource::from($this);
    }
}
