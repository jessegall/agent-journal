<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use App\Http\Requests\Concerns\ReadsOptionalInput;
use App\Http\Requests\Services\Enums\ServiceGroup;
use App\Http\Requests\Web\Concerns\ReadsRouteValue;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

#[Scoped]
final class SettingsRequest extends FormRequest
{
    use ReadsOptionalInput;
    use ReadsRouteValue;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['entry' => [
            'nullable',
            'ulid',
        ]];
    }

    /**
     * The request of the log the address opens beside the list, when it names one.
     */
    public function openedRequestId(): string|null
    {
        return $this->optionalString('entry');
    }

    /**
     * The section the address opens: the group of settings it names, the services or request log its route stands
     * for, or '' for the first.
     */
    public function section(): string
    {
        if ($this->hasRouteValue('settingGroup')) {
            return $this->routeText('settingGroup');
        }

        if (! $this->hasRouteValue('section')) {
            return '';
        }

        return $this->routeText('section');
    }

    /**
     * The group of services the address opens in the services section, the engine's when it names none.
     */
    public function serviceGroup(): ServiceGroup
    {
        if (! $this->hasRouteValue('group')) {
            return ServiceGroup::Engine;
        }

        return ServiceGroup::from($this->routeText('group'));
    }

    /**
     * The service whose log the address opens in the services section, or '' for none.
     */
    public function service(): string
    {
        if (! $this->hasRouteValue('service')) {
            return '';
        }

        return $this->routeText('service');
    }
}
