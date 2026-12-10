<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Requests\Scripts;

use App\Deprecated\Http\Contracts\LiveSubject;
use App\Deprecated\Http\Requests\Web\Concerns\ParsesRouteValue;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The profile whose script page is read, by its key in the address.
 *
 * @deprecated
 */
#[Scoped]
final class ProfileScriptRequest extends FormRequest implements LiveSubject
{
    use ParsesRouteValue;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    public function profileKey(): StartProfileKey
    {
        return StartProfileKey::fromString($this->routeText('profile'));
    }

    /**
     * The profile whose script the page follows, by its key.
     */
    public function liveSubject(): string
    {
        return $this->profileKey()->key;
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
