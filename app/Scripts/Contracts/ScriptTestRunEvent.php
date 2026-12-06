<?php

declare(strict_types=1);

namespace App\Scripts\Contracts;

use App\Scripts\Events\ScriptTestEvent;
use App\Scripts\ScriptEntity;

/**
 * Something that happened to one run of a script's test: it was queued, or it went on.
 */
interface ScriptTestRunEvent extends ScriptEntity, ScriptTestEvent {}
