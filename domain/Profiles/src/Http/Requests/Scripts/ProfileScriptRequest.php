<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Requests\Scripts;

use App\Http\Requests\Web\Concerns\ReadsRouteValue;
use App\Profiles\ProfileKey;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The profile whose script page is read, by its key in the address.
 */
#[Scoped]
final class ProfileScriptRequest extends FormRequest
{
    use ReadsRouteValue;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    public function profileKey(): ProfileKey
    {
        return ProfileKey::fromString($this->routeText('profile'));
    }

    public function templateSearch(): string
    {
        return $this->string('template_search')->limit(120, '')->value();
    }

    public function templatePage(): int
    {
        return max(1, $this->integer('template_page', 1));
    }
}
