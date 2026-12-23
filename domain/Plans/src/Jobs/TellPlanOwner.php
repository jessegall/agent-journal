<?php

declare(strict_types=1);

namespace Domain\Plans\Jobs;

// Resolves plan reports already stored in the outbox under this name.
class_alias(NotifyPlanStatus::class, __NAMESPACE__.'\\TellPlanOwner');
