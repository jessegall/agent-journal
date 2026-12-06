<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles\Scopes;

use App\Profiles\Models\Profile;
use App\Profiles\Models\ProfileRevision;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\RecordScope;
use Illuminate\Database\Eloquent\Model;

/**
 * One numbered revision of a profile.
 *
 * @implements RecordScope<ProfileRevision>
 */
final readonly class NumberedProfileRevisionScope implements RecordScope
{
    public function __construct(private Profile $profile, private int $revision) {}

    public function accepts(Model $model): bool
    {
        return $model instanceof ProfileRevision;
    }

    /**
     * @param  JournalBuilder<ProfileRevision>  $query
     */
    public function apply(JournalBuilder $query): void
    {
        $query->ofProfile($this->profile)->atRevision($this->revision);
    }
}
