<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\IssueArtifactLink;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\StagesData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Secrets\StagedSeal;
use App\Engine\Secrets\StagedSeals;
use Closure;
use Domain\Artifacts\Data\ArtifactLinkReceiptData;
use Domain\Artifacts\Dto\LinkIssue;
use Domain\Artifacts\Enums\LinkLifetime;
use Domain\Artifacts\Exceptions\LinkRefused;
use Domain\Artifacts\Jobs\EraseLinkSecret;
use Domain\Artifacts\Jobs\RemoveReleaseFolder;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactLink;
use Domain\Artifacts\Models\ArtifactRelease;
use Domain\Artifacts\Support\LinkSharer;
use Domain\Artifacts\Support\ReleaseRules;
use Generator;
use Illuminate\Support\Carbon;
use Override;

/**
 * @implements StagesData<IssueArtifactLinkCommand>
 */
#[Handles(IssueArtifactLinkCommand::class)]
final readonly class IssueArtifactLinkHandler extends CommandHandler implements StagesData
{
    public function __construct(
        private LinkSharer $sharer,
        private ReleaseRules $rules,
        private StagedSeals $seals,
    ) {}

    /**
     * Issues the link once, and gives the same receipt when the same person asks the same again after a lost answer.
     *
     * @param  IssueArtifactLinkCommand  $command
     * @param  Actor  $actor
     * @param  Artifact  $artifact
     * @param  StagedSeal<string>  $seal
     * @return Generator<mixed, RemoveReleaseFolder|EraseLinkSecret, mixed, ArtifactLinkReceiptData>
     */
    public function handle(
        IssueArtifactLinkCommand $command,
        Actor $actor,
        Artifact $artifact,
        StagedSeal $seal,
    ): Generator {
        $person = $this->sharer->personOf($actor)->getOrThrow(LinkRefused::personOnly());

        $issue = $command->issue;
        $current = ArtifactLink::findById($artifact->id);

        foreach ($current->flatMap(
            $this->receiptAgain(?, $person, $issue),
        ) as $receipt) {
            return $receipt;
        }

        $rules = $this->rules->number();
        $release = self::approvable($artifact, $person, $issue, $rules);

        ArtifactLink::issue($artifact, $person, $issue, $release, $rules, $seal->take());

        foreach ($current->flatMap(static fn (ArtifactLink $link): Option => $link->secret_reference) as $reference) {
            yield new EraseLinkSecret($artifact->id, $reference);
        }

        $release->approve($artifact, $person);

        $replaced = iterator_to_array($current->flatMap(static fn (ArtifactLink $link): Option => $link->release_id));

        if ($replaced !== []) {
            ArtifactRelease::query()->whereKey($replaced)->delete();
        }

        foreach ($replaced as $releaseId) {
            yield new RemoveReleaseFolder($releaseId);
        }

        $link = ArtifactLink::query()->findOrFail($artifact->id);

        return self::receiptOf($link, $release);
    }

    /**
     * The secret sealed before the transaction, for the link as it is made next.
     *
     * @param  IssueArtifactLinkCommand  $command
     * @return StagedSeal<string>
     */
    #[Override]
    public function stagedFor(Command $command): StagedSeal
    {
        return $this->seals->of($this->sealFor($command, ?));
    }

    /**
     * The reference of the sealed secret; none for a press without one.
     *
     * @param  IssueArtifactLinkCommand  $command
     * @param  Closure(string, string): string  $seal
     * @return Option<string>
     */
    private function sealFor(IssueArtifactLinkCommand $command, Closure $seal): Option
    {
        $owner = ArtifactLink::secretOwner($command->artifactId, $command->issue->generation + 1);

        return $command->issue->secret->map(static fn (string $secret): string => $seal($secret, $owner));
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
            && $link->password_digest->isSameAs($issue->passwordDigest)
            && $link->plays === $issue->plays
            && self::daysOf($link) === $issue->lifetime->value;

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
     * How many days the link was made for; 0 for one that never ends.
     */
    private static function daysOf(ArtifactLink $link): int
    {
        return Option::fromValue($link->expires_at)
            ->map(static fn (Carbon $end): int => (int) round($link->issued_at->diffInDays($end)))
            ->getOrElse(LinkLifetime::Never->value);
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
            'expiresAt' => Option::fromValue($link->expires_at)
                ->map(static fn (Carbon $end): string => $end->utc()->toIso8601String()),
            'asksPassword' => $link->password_digest->isDefined(),
        ]);
    }
}
