<?php

declare(strict_types=1);

namespace Domain\Instructions\Events;

/**
 * A draft was published, so everybody finds the instruction.
 */
final readonly class UserInstructionPublished extends UserInstructionUpdated {}
