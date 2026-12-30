<?php

declare(strict_types=1);

namespace Domain\Artifacts\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * The design system a next version is to be drawn with; none for without one.
 */
final readonly class SystemSwitch
{
    /**
     * @param  Option<SystemInForce>  $system
     */
    public function __construct(public Option $system = new None()) {}
}
