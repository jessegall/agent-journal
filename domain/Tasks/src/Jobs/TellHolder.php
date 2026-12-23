<?php

declare(strict_types=1);

namespace Domain\Tasks\Jobs;

// Resolves task reports already stored in the outbox under this name.
class_alias(NotifyTaskChange::class, __NAMESPACE__.'\\TellHolder');
