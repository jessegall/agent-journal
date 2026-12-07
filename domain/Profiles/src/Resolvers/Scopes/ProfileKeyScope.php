<?php

declare(strict_types=1);

namespace Domain\Profiles\Resolvers\Scopes;

use App\Sessions\Exceptions\ProfileMissing;
use Domain\Profiles\Models\Profile;
use App\Sessions\Support\StartProfileKey;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\RefusingScope;
use Exception;
use Illuminate\Database\Eloquent\Model;

/**
 * The profile with this key, retired or not.
 *
 * @implements RefusingScope<Profile>
 */
final readonly class ProfileKeyScope implements RefusingScope
{
    public function __construct(private StartProfileKey $key) {}

    public function accepts(Model $model): bool
    {
        return $model instanceof Profile;
    }

    /**
     * @param  JournalBuilder<Profile>  $query
     */
    public function apply(JournalBuilder $query): void
    {
        $query->withKey($this->key);
    }

    public function missing(): Exception
    {
        return ProfileMissing::for($this->key);
    }
}
