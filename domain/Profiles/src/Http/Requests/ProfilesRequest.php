<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Requests;

use App\Deprecated\Http\Requests\Web\TargetFormRequest;
use Domain\Profiles\Values\ProfileKey;
use Illuminate\Container\Attributes\Scoped;

/**
 * A profile's page route: the profile read beside the list, named by its key.
 *
 * @deprecated
 */
#[Scoped]
final class ProfilesRequest extends TargetFormRequest
{
    protected function targetParameter(): string
    {
        return 'profile';
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    public function targetProfileKey(): ProfileKey
    {
        return ProfileKey::fromString($this->target());
    }
}
