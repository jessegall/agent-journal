<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The request for the journal's automation list without a selected record.
 */
#[Scoped]
final class AutomationIndexRequest extends AutomationRequest {}
