<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Commands\RecordSkillRequest;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Skills\SkillResolver;
use App\Deprecated\Skills\Models\Skill;
use App\Deprecated\Skills\Models\SkillRequest;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Skills\Commands\RecordSkillRequest\RecordSkillRequestCommand;

/**
 * Keeps the request against the revision it wrote.
 *
 * @deprecated
 */
final readonly class RecordSkillRequestHandler implements CommandHandler
{
    /**
     * @param  SkillResolver<Skill>  $skill
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private SkillResolver $skill,

    ) {}

    public function handle(RecordSkillRequestCommand $command): SkillRequest
    {
        $revision = $this->skill->byId($command->skillId)->resolve()->revisions()->findOrFail($command->revisionId);

        return $revision->createSkillRequest($command->author, $command->requestId, $command->inputDigest);
    }
}
