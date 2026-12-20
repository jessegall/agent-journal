<?php

declare(strict_types=1);

namespace Domain\Instructions\Events;

use App\Engine\Domains\Contracts\TextBeingWritten;

/**
 * Somebody wrote in the text of an instruction on its own page, and may still be writing.
 */
final readonly class UserInstructionTextWritten extends UserInstructionUpdated implements TextBeingWritten {}
