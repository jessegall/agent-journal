<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Plans\Events\PlanCompleted;
use Domain\Plans\PlansDomain;

/**
 * Stands in for the listener of a completed plan, and does nothing.
 */
#[RequiresOptionalDomain(PlansDomain::class)]
final class QuietListener
{
    public function handle(PlanCompleted $completed): void {}
}
