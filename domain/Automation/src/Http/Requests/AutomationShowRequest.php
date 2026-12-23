<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The request for the automation beside its list.
 */
#[Scoped]
final class AutomationShowRequest extends AutomationRequest {}
