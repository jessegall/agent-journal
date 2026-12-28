<?php

declare(strict_types=1);

namespace Domain\Scripts\Events;

/**
 * A user let the newest version of a script run for others than its writer.
 */
final readonly class ScriptApproved extends ScriptUpdated {}
