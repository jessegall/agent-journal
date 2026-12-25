<?php

declare(strict_types=1);

namespace Domain\Instructions\Events;

/**
 * A user approved a proposal, so agents follow it from now on.
 */
final readonly class UserInstructionApproved extends UserInstructionUpdated {}
