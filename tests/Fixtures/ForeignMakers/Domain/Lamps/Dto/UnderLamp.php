<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignMakers\Domain\Lamps\Dto;

use Domain\Core\Agents\Contracts\AgentPlace;

/**
 * The place under a lamp, where an agent may run.
 */
final readonly class UnderLamp implements AgentPlace {}
