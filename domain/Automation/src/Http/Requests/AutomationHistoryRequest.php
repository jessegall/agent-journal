<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The record whose history is being opened.
 */
#[Scoped]
final class AutomationHistoryRequest extends AutomationRequest {}
