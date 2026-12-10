<?php

declare(strict_types=1);

namespace App\Skills\Commands\Support;

use App\Actors\ActorReference;
use App\Resolvers\Skills\ActorSkillRequestResolver;
use App\Resolvers\Skills\SkillResolver;
use App\Skills\CanonicalRenderer;
use App\Skills\ConditionTree;
use App\Skills\Data\SkillRevisionResult;
use App\Skills\DraftSkill;
use App\Skills\Dtos\SkillDraft;
use App\Skills\Dtos\SkillOwner;
use App\Skills\Exceptions\SkillRequestReused;
use App\Skills\Models\SkillRevision;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * What every stored skill write shares: the replay of a request id it already answered, the check of a draft against
 * the condition tree and the renderer's limits, and the answer of a written revision. The handler using it takes a
 * ConditionTree named conditions and a CanonicalRenderer named renderer.
 *
 * @property-read ConditionTree $conditions
 * @property-read CanonicalRenderer $renderer
 *
 * @deprecated
 */
trait WritesStoredSkills
{
    /**
     * The answer of the request id when it was answered before with the same input; none for a new request.
     *
     * @return Option<SkillRevisionResult>
     *
     * @throws SkillRequestReused when the id was used for other input
     */
    private function repeatedResult(ActorReference $author, string $requestId, string $inputDigest): Option
    {
        $found = ActorSkillRequestResolver::of($author, $requestId)->resolve();

        if ($found->isEmpty()) {
            return None::create();
        }

        $repeatedRequest = $found->get();

        if (! $repeatedRequest->hasInputDigest($inputDigest)) {
            throw SkillRequestReused::for($requestId);
        }

        return new Some($this->revisionResultOf($repeatedRequest->revision, $requestId));
    }

    /**
     * Refuses a draft whose condition or content the renderer does not take.
     */
    private function assertDraftRenders(string $key, SkillDraft $draft): void
    {
        $condition = $this->conditions->fromJson($draft->conditionJson());

        $this->renderer->render(new DraftSkill($key, $draft, $condition), SkillOwner::stored());
    }

    private function revisionResultOf(SkillRevision $revision, string $requestId): SkillRevisionResult
    {
        $revisionResource = $revision->asResource();

        $skill = SkillResolver::one($revisionResource->skillId)->resolve();
        $skillResource = $skill->asResource();

        return new SkillRevisionResult(
            $skillResource->id,
            $skillResource->number,
            $revisionResource->revision,
            true,
            $requestId,
        );
    }
}
