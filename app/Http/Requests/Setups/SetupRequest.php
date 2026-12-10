<?php

declare(strict_types=1);

namespace App\Http\Requests\Setups;

use App\Http\Contracts\LiveSubject;
use App\Http\Requests\Web\Concerns\ParsesRouteValue;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A request about one of the owner's setup runs, named in the address.
 *
 * @deprecated
 */
#[Scoped]
final class SetupRequest extends FormRequest implements LiveSubject
{
    use ParsesRouteValue;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    public function runId(): string
    {
        return $this->routeText('run');
    }

    /**
     * The setup run the open step follows.
     */
    public function liveSubject(): string
    {
        return $this->runId();
    }
}
