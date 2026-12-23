<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

// Resolves scheduled jobs already stored under this name.
class_alias(NotifySubagentProgress::class, __NAMESPACE__.'\\NoticeSilentSubagents');
