<?php

declare(strict_types=1);

namespace Domain\Instructions\Events;

/**
 * An instruction got the text of an earlier version again.
 */
final readonly class UserInstructionRestored extends UserInstructionUpdated {}
