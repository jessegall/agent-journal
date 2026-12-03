<?php

declare(strict_types=1);

namespace App\Profiles\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Profiles\Concerns\PreventsRevisionUpdates;
use App\Profiles\Resources\ProfileDraftRevisionResource;
use App\Records\Contracts\ReadableModel;
use App\Scripts\Data\ScriptSource;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;

/**
 * @property string $id
 * @property string $profile_key
 * @property int $revision
 * @property ScriptSource $script_source
 * @property string $author_type
 * @property string $author_id
 * @property CarbonImmutable $created_at
 *
 * @mixin \Eloquent
 */
final class ProfileDraftRevision extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;
    use PreventsRevisionUpdates;

    public const null UPDATED_AT = null;

    protected function casts(): array
    {
        return [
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

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ProfileDraftRevisionResource
    {
        return ProfileDraftRevisionResource::from($this);
    }
}
