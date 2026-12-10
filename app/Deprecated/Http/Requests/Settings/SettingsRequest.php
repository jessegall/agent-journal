<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Settings;

use App\Deprecated\Http\Requests\Services\Enums\ServiceGroup;
use App\Deprecated\Http\Requests\Web\Concerns\ParsesRouteValue;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * @deprecated
 */
#[Scoped]
final class SettingsRequest extends FormRequest
{
    use ParsesRouteValue;

    /** The section of the services and their logs. */
    public const string SERVICES = 'services';

    /** The section of the request log. */
    public const string REQUEST_LOG = 'request-log';

    /**
     * The request of the log the address opens beside the list, when it names one.
     */
    public function openedRequestId(): string|null
    {
        if (! $this->hasRouteValue('entry')) {
            return null;
        }

        return $this->routeText('entry');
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

    public function isServicesOpen(): bool
    {
        return $this->section() === self::SERVICES;
    }

    public function isRequestLogOpen(): bool
    {
        return $this->section() === self::REQUEST_LOG;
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
