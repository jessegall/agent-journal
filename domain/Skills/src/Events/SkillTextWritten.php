<?php

declare(strict_types=1);

namespace Domain\Skills\Events;

use App\Engine\Domains\Contracts\TextBeingWritten;

/**
 * Somebody wrote in the text of a skill on its own page, and may still be writing.
 */
final readonly class SkillTextWritten extends SkillUpdated implements TextBeingWritten {}
