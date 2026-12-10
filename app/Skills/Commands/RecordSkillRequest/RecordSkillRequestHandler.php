<?php

declare(strict_types=1);

namespace App\Skills\Commands\RecordSkillRequest;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Skills\SkillResolver;
use App\Skills\Models\Skill;
use App\Skills\Models\SkillRequest;
use App\Support\Resolver\Attributes\Lock;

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
