<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The request of the page the findings of a check are gone through on.
 */
#[Scoped]
final class PluginFindingsShowRequest extends PluginCheckRunRequest {}
