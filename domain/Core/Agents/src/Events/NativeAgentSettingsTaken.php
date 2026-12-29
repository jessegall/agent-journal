<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

/**
 * A native agent took over the model and effort its driver reported.
 */
final readonly class NativeAgentSettingsTaken extends AgentUpdated {}
