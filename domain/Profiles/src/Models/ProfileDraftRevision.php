<?php

declare(strict_types=1);

namespace Domain\Profiles\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\Linkable;
use Domain\Profiles\Concerns\PreventsRevisionUpdates;
use App\Sessions\Support\StartProfileKey;
use Domain\Profiles\Resources\ProfileDraftRevisionResource;
use Domain\Scripts\Data\ScriptSource;
use App\Support\Eloquent\Casts\StringValueCast;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property StartProfileKey $profile_key
 * @property int $revision
 * @property ScriptSource $script_source
 * @property string $author_type
 * @property string $author_id
 * @property CarbonImmutable $created_at
 *
 * @mixin \Eloquent
 */
final class ProfileDraftRevision extends JournalModel
{
    use Linkable;
    use PreventsRevisionUpdates;

    public const null UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'profile_key' => StringValueCast::class.':'.StartProfileKey::class,
            'revision' => 'integer',
            'script_source' => ScriptSource::class,
        ];
    }

    // ----------[ Constructors ]----------

    public static function create(ProfileDraft $draft, ScriptSource $script, ActorReference $author): self
    {
        $profileDraftRevision = new self();
        $profileDraftRevision->profile_key = $draft->profile_key;
        $profileDraftRevision->revision = $draft->revision + 1;
        $profileDraftRevision->script_source = $script;
        $profileDraftRevision->author_type = $author->type;
        $profileDraftRevision->author_id = $author->id;
        $profileDraftRevision->save();

        return $profileDraftRevision;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ProfileDraftRevisionResource
    {
        return ProfileDraftRevisionResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * The profile the record belongs to.
     *
     * @return BelongsTo<ProfileDraft, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(ProfileDraft::class, 'profile_key');
    }
}
