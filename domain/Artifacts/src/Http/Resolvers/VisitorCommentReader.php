<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use Domain\Artifacts\Commands\RemoveAllVisitorComments\RemoveAllVisitorCommentsCommand;
use Domain\Artifacts\Commands\RemoveVisitorComment\RemoveVisitorCommentCommand;
use Domain\Artifacts\Commands\SendVisitorComment\SendVisitorCommentCommand;
use Domain\Artifacts\Http\Data\VisitorCommentData;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactVisitorComment;
use Domain\Artifacts\Policies\ArtifactPolicy;
use Domain\Artifacts\Support\AgentOfArtifactAccess;

/**
 * What visitors wrote on the link of an artifact, the newest first.
 */
final readonly class VisitorCommentReader
{
    public function __construct(
        private CurrentActor $current,
        private AgentOfArtifactAccess $access,
        private ArtifactPolicy $policy,
    ) {}

    /**
     * The newest comments of visitors on the artifact.
     *
     * @param  string  $artifactId
     * @return list<VisitorCommentData>
     */
    public function commentsOn(string $artifactId): array
    {
        $comments = ArtifactVisitorComment::query()->forArtifact($artifactId)->latest('created_at')
            ->limit(ArtifactVisitorComment::SHOWN_LIMIT)->get();

        $maySend = $this->maySend($artifactId);

        return $comments
            ->map($this->dataOf(?, $maySend))
            ->values()->all();
    }

    /**
     * The press that deletes every comment of visitors on the artifact; empty for who may not.
     *
     * @param  string  $artifactId
     * @return list<PageActionData>
     */
    public function removingAllOf(string $artifactId): array
    {
        $person = $this->current->actor();

        $isAllowed = Artifact::findById($artifactId)
            ->filter(fn (Artifact $artifact): bool => $this->policy->commentRemover($person, $artifact)->isDefined())
            ->isDefined();

        if (! $isAllowed) {
            return [];
        }

        $remove = PageActionData::ofCommand(
            __('artifacts.visitor_comment.delete_all'),
            RemoveAllVisitorCommentsCommand::class,
            $artifactId,
            ReaderActionAddress::STAYING,
        );

        return [$remove->withConfirm(__('artifacts.visitor_comment.delete_all_confirm'))->asDangerous()];
    }

    /**
     * Whether the person who looks may write to the agent of the artifact.
     */
    private function maySend(string $artifactId): bool
    {
        $person = $this->current->actor();

        return Artifact::findById($artifactId)
            ->filter(fn (Artifact $artifact): bool => $this->access->isOpenTo($person, $artifact->actor_id))
            ->isDefined();
    }

    /**
     * One comment with what can be done with it.
     */
    private function dataOf(ArtifactVisitorComment $comment, bool $maySend): VisitorCommentData
    {
        $values = [
            'commentId' => $comment->id,
            ...ReaderActionAddress::STAYING,
        ];

        $remove = PageActionData::ofCommand(
            __('core.frontend.words.delete'),
            RemoveVisitorCommentCommand::class,
            $comment->artifact_id,
            $values,
        );

        return VisitorCommentData::from([
            'id' => $comment->id,
            'name' => $comment->name,
            'body' => $comment->body,
            'version' => $comment->version,
            'sentAt' => $comment->asResource()->createdAt->utc()->toIso8601String(),
            'send' => $this->sendingOf($comment, $values, $maySend),
            'isSent' => $comment->handled_at !== null,
            'remove' => $remove->withConfirm(__('artifacts.visitor_comment.delete_confirm'))->asDangerous(),
        ]);
    }

    /**
     * The press that gives the comment to the agent; none once it was pressed, or for who may not write to it.
     *
     * @param  ArtifactVisitorComment  $comment
     * @param  array<string, string>  $values
     * @param  bool  $maySend
     * @return Option<PageActionData>
     */
    private function sendingOf(ArtifactVisitorComment $comment, array $values, bool $maySend): Option
    {
        if ($comment->handled_at !== null || ! $maySend) {
            return new None();
        }

        return new Some(PageActionData::ofCommand(
            __('artifacts.visitor_comment.send'),
            SendVisitorCommentCommand::class,
            $comment->artifact_id,
            $values,
        ));
    }
}
