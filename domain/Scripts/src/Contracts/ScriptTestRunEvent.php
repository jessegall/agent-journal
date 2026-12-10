<?php

declare(strict_types=1);

namespace Domain\Scripts\Contracts;

use Domain\Scripts\Events\ScriptTestEvent;

/**
 * Something that happened to one run of a script's test: it was queued, or it went on.
 *
 * @deprecated
 */
interface ScriptTestRunEvent extends ScriptTestEvent {}
