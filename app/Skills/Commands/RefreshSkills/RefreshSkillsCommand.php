<?php

declare(strict_types=1);

namespace App\Skills\Commands\RefreshSkills;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use App\Skills\Data\RefreshResult;
use App\Skills\SkillCommand;

/**
 * The journal checks and renders the whole catalogue as one generation, reusing the previous one when nothing changed,
 * and records a publication intent for every running session whose selection changed. Only the system runs it.
 *
 * @extends SkillCommand<RefreshResult>
 */
#[HandledBy(RefreshSkillsHandler::class)]
#[CommandEntryAttribute(CommandEntry::SkillRefresh, 'skill refresh')]
final readonly class RefreshSkillsCommand extends SkillCommand {}
