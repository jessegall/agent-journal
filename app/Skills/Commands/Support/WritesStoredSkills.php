<?php

declare(strict_types=1);

namespace App\Skills\Commands\Support;

use App\Actors\ActorReference;
use App\Resolvers\Skills\ActorSkillRequestResolver;
use App\Resolvers\Skills\SkillResolver;
use App\Skills\CanonicalRenderer;
use App\Skills\ConditionTree;
use App\Skills\Contracts\SkillCondition;
use App\Skills\Data\SkillRevisionResult;
use App\Skills\DraftSkill;
use App\Skills\Dtos\SkillDraft;
use App\Skills\Dtos\SkillOwner;
use App\Skills\Exceptions\SkillRequestReused;
use App\Skills\Models\Skill;
use App\Skills\Models\SkillRequest;
use App\Skills\Models\SkillRevision;
use Closure;

/**
 * What every stored skill write shares: the replay of a request id it already answered, the check of a draft against
 * the condition tree and the renderer's limits, and appending a revision. The handler using it takes a ConditionTree
 * named conditions and a CanonicalRenderer named renderer.
 *
 * @property-read ConditionTree $conditions
 * @property-read CanonicalRenderer $renderer
 */
trait WritesStoredSkills
{
    private const string EVERYONE_CONDITION = '{"type":"everyone","version":1}';

    /**
     * The result of the request id when it was answered before with the same input, or of the write it runs now.
     *
     * @param  Closure(): SkillRevision  $write
     *
     * @throws SkillRequestReused when the id was used for other input
     */
    private function once(
        ActorReference $author,
        string $requestId,
        string $inputDigest,
        Closure $write,
    ): SkillRevisionResult {
        $found = ActorSkillRequestResolver::of($author, $requestId)->resolve();

        if ($found->isDefined()) {
            $repeatedRequest = $found->get();

            return $this->repeatRequest($repeatedRequest, $requestId, $inputDigest);
        }

        $revision = $write();
        SkillRequest::create($author, $requestId, $inputDigest, $revision);

        return $this->revisionResultOf($revision, $requestId);
    }

    /**
     * Writes the draft as the skill's next revision and makes it current.
     */
    private function appendRevision(
        Skill $skill,
        SkillDraft $draft,
        SkillCondition $condition,
        ActorReference $author,
        string|null $sourceKey = null,
        string|null $sourceDigest = null,
    ): SkillRevision {
        $number = $skill->next_revision_number;
        $revision = $skill->createSkillRevision($draft, $condition, $author, $sourceKey, $sourceDigest, $number);
        $skill->makeCurrent($revision);

        return $revision;
    }

    /**
     * Appends an earlier revision's content as the next revision, with its condition checked again today.
     */
    private function restoreFrom(
        Skill $skill,
        SkillRevision $repeatedRequest,
        SkillCondition $condition,
        ActorReference $author,
    ): SkillRevision {
        return $this->appendRevision(
            $skill,
            $repeatedRequest->draft,
            $condition,
            $author,
            $repeatedRequest->source_key,
            $repeatedRequest->source_digest,
        );
    }

    /**
     * The draft's condition, Everyone when it names none, after the draft passed every limit the renderer checks.
     */
    private function checkedCondition(string $key, SkillDraft $draft): SkillCondition
    {
        $conditionJson = trim($draft->condition) === '' ? self::EVERYONE_CONDITION : $draft->condition;
        $condition = $this->conditions->fromJson($conditionJson);
        $this->renderer->render(new DraftSkill($key, $draft, $condition), SkillOwner::stored());

        return $condition;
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

    private function repeatRequest(
        SkillRequest $repeatedRequest,
        string $requestId,
        string $inputDigest,
    ): SkillRevisionResult {
        if ($repeatedRequest->hasInputDigest($inputDigest)) {
            $repeatedRevision = $repeatedRequest->revision;

            return $this->revisionResultOf($repeatedRevision, $requestId);
        }

        throw SkillRequestReused::for($requestId);
    }
}
