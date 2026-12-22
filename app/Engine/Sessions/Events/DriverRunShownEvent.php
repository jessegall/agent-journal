<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

/**
 * A change of a run that shows on the agent's bar, menu or chat: it starts, ends or is stopped, a turn starts or ends,
 * or its use of context changes; not each tool it uses, which pages that show only those listen to apart.
 */
interface DriverRunShownEvent extends DriverRunEvent {}
