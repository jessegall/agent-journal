<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\IssueArtifactLink;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Artifacts\Data\ArtifactLinkReceiptData;
use Domain\Artifacts\Dto\LinkIssue;
use Domain\Artifacts\Exceptions\LinkRefused;
use Domain\Artifacts\Jobs\RemoveReleaseFolder;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactLink;
use Domain\Artifacts\Models\ArtifactRelease;
use Domain\Artifacts\Support\LinkSharer;
use Domain\Artifacts\Support\ReleaseIntegrity;
use Domain\Artifacts\Support\ReleaseRules;
use Generator;

#[Handles(IssueArtifactLinkCommand::class)]
final readonly class IssueArtifactLinkHandler extends CommandHandler
{
    public function __construct(
        private LinkSharer $sharer,
        private ReleaseRules $rules,
        private ReleaseIntegrity $integrity,
    ) {}

    /**
     * Issues the link once, and gives the same receipt when the same person asks the same again after a lost answer.
     *
     * @param  IssueArtifactLinkCommand  $command
     * @param  Actor  $actor
     * @param  Artifact  $artifact
     * @return Generator<mixed, RemoveReleaseFolder, mixed, ArtifactLinkReceiptData>
     */
    public function handle(IssueArtifactLinkCommand $command, Actor $actor, Artifact $artifact): Generator
    {
        $person = $this->sharer->personOf($actor)->getOrThrow(LinkRefused::personOnly());

        $issue = $command->issue;
        $current = ArtifactLink::findById($artifact->id);

        foreach ($current->flatMap(
            fn (ArtifactLink $link): Option => $this->receiptAgain($link, $person, $issue),
        ) as $receipt) {
            return $receipt;
        }

        $rules = $this->rules->number();
        $release = self::approvable($artifact, $person, $issue, $rules);

        $this->integrity->assertIntact($release);

        ArtifactLink::issue($artifact, $person, $issue, $release, $rules);

        $release->approve($artifact, $person);

        $replaced = $current->flatMap(static fn (ArtifactLink $link): Option => $link->release_id);

        foreach ($replaced as $releaseId) {
            ArtifactRelease::query()->whereKey($releaseId)->delete();

            yield new RemoveReleaseFolder($releaseId);
        }

        $link = ArtifactLink::query()->findOrFail($artifact->id);

        return self::receiptOf($link, $release);
    }

    /**
     * The ready copy the person reviewed and can still approve.
     */
    private static function approvable(
        Artifact $artifact,
        Actor $person,
        LinkIssue $issue,
        string $rules,
    ): ArtifactRelease {
        return ArtifactRelease::query()->forArtifact($artifact->id)->reviewOpen()->whereKey($issue->releaseId)
            ->option()
            ->filter(static fn (ArtifactRelease $release): bool => $release->isApprovableBy($person, $issue, $rules))
            ->getOrThrow(LinkRefused::reviewAgain());
    }

    /**
     * The receipt of the link when this very person asked for it with these very inputs; none for anything else.
     *
     * @param  ArtifactLink  $link
     * @param  Actor  $actor
     * @param  LinkIssue  $issue
     * @return Option<ArtifactLinkReceiptData>
     */
    private function receiptAgain(ArtifactLink $link, Actor $actor, LinkIssue $issue): Option
    {
        $isSame = $link->operation_id === $issue->operationId
            && $link->issuer_actor_id === $actor->actorId()
            && $link->generation === $issue->generation + 1
            && $link->secret_digest->isSameAs(new Some($issue->secretDigest))
            && $link->release_id->isSameAs(new Some($issue->releaseId))
            && (int) round($link->issued_at->diffInDays($link->expires_at)) === $issue->lifetime->value;

        if (! $isSame) {
            return new None();
        }

        $release = ArtifactRelease::query()->findOrFail($issue->releaseId);

        if (! $release->manifest_hash->isSameAs(new Some($issue->manifestHash))) {
            return new None();
        }

        return new Some(self::receiptOf($link, $release));
    }

    /**
     * The receipt of the link.
     */
    private static function receiptOf(ArtifactLink $link, ArtifactRelease $release): ArtifactLinkReceiptData
    {
        return ArtifactLinkReceiptData::from([
            'operationId' => $link->operation_id,
            'generation' => $link->generation,
            'origin' => $release->origin,
            'expiresAt' => $link->expires_at->utc()->toIso8601String(),
        ]);
    }
}
