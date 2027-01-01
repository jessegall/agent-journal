<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * A driver start that would cut something off, with the refusal code a caller answers by.
 */
final class DriverStartRefused extends DomainRefusal
{
    /**
     * Refuses a start whose image is gone, was built on another machine or no longer has the bytes it ran on.
     */
    public static function imageUnavailable(): self
    {
        return new self(
            'driver_start.image_unavailable',
            __('core.engine.drivers.driver_start_refused.image_unavailable'),
        );
    }

    /**
     * Refuses a start on an image whose protected files or settings differ from those it was built with.
     */
    public static function changedImage(): self
    {
        return new self('driver_start.changed_image', __('core.engine.drivers.driver_start_refused.changed_image'));
    }

    /**
     * Refuses a start for which more than one domain offers an image.
     */
    public static function ambiguousImage(): self
    {
        return new self('driver_start.ambiguous_image', __('core.engine.drivers.driver_start_refused.ambiguous_image'));
    }

    /**
     * Refuses a start by the journal of a driver only a terminal starts.
     */
    public static function notLaunchable(): self
    {
        return new self('driver_start.not_launchable', __('core.engine.drivers.driver_start_refused.not_launchable'));
    }

    /**
     * Refuses a start while the agent's earlier program still runs and cannot be ended.
     */
    public static function driverNotEnded(): self
    {
        return new self(
            'driver_start.driver_not_ended',
            __('core.engine.drivers.driver_start_refused.driver_not_ended'),
        );
    }

    /**
     * Refuses to forget a session that changed since it was shown.
     */
    public static function sessionChanged(): self
    {
        return new self('driver_start.session_changed', __('core.engine.drivers.driver_start_refused.session_changed'));
    }

    /**
     * Refuses to forget a session while the agent works in it.
     */
    public static function sessionBusy(): self
    {
        return new self('driver_start.session_busy', __('core.engine.drivers.driver_start_refused.session_busy'));
    }
}
