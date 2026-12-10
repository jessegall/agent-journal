<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Commands\AppendSkillRevision;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Skills\Dtos\SkillDraft;
use App\Deprecated\Skills\SkillCommand;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * Writes a checked draft as a skill's next revision and makes it current; a copy or a restore names its source.
 * Only making, copying, revising and restoring a skill run it. Answers the revision.
 *
 * @extends SkillCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class AppendSkillRevisionCommand extends SkillCommand
{
    public function __construct(
        public string $skillId,
        public SkillDraft $draft,
        public ActorReference $author,
        public string|null $sourceKey = null,
        public string|null $sourceDigest = null,
    ) {}
}
