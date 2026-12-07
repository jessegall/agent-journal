<?php

declare(strict_types=1);

namespace Domain\Profiles\Support\Casts;

use App\Sessions\Data\ProfileBase;
use App\Sessions\Exceptions\BuiltInProfileMissing;
use App\Sessions\Support\StartProfileKey;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Stores the built-in profile a revision starts from by its key, and reads it back as that base's data.
 *
 * @implements CastsAttributes<ProfileBase, ProfileBase>
 */
final class ProfileBaseCast implements CastsAttributes
{
    /**
     * @param  array<string, mixed>  $attributes
     *
     * @throws BuiltInProfileMissing
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ProfileBase
    {
        return ProfileBase::of(StartProfileKey::fromString((string) $value));
    }

    /**
     * @param  ProfileBase  $value
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): string
    {
        return $value->key->key;
    }
}
