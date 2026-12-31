<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Secrets\Exceptions\SecretUnreadable;
use Domain\Artifacts\Exceptions\LinkRefused;
use Domain\Artifacts\Http\Requests\ShowLinkRequest;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactLink;
use Domain\Artifacts\Models\ArtifactRelease;
use Domain\Artifacts\Support\LinkSharer;
use Illuminate\Http\JsonResponse;

/**
 * Shows the whole link of an artifact again to a person who may share it.
 */
#[Policy(Artifact::class, Authorize::Use)]
#[Policy(Artifact::class, Authorize::Read)]
final readonly class ShowLinkController
{
    public function __construct(
        private CurrentActor $actors,
        private LinkSharer $sharer,
        private SecretStorage $secrets,
    ) {}

    /**
     * Answers the open link to the dialog alone: never as a page value or flash data, which a browser keeps.
     */
    public function __invoke(ShowLinkRequest $request): JsonResponse
    {
        $this->sharer->personOf($this->actors->actor())->getOrThrow(LinkRefused::personOnly());

        return new JsonResponse(['link' => $this->linkOf($request->recordId())->getOrElse(null)]);
    }

    /**
     * The link with its secret; none once it no longer opens, or when its secret was not kept.
     *
     * @param  string  $artifactId
     * @return Option<string>
     */
    private function linkOf(string $artifactId): Option
    {
        return ArtifactLink::query()->whereKey($artifactId)->open()->option()
            ->flatMap($this->addressOf(...));
    }

    /**
     * The address of the link; none when its secret or its release is gone, or the secret no longer opens.
     *
     * @param  ArtifactLink  $link
     * @return Option<string>
     */
    private function addressOf(ArtifactLink $link): Option
    {
        $owner = ArtifactLink::secretOwner($link->artifact_id, $link->generation);

        foreach ($link->secret_reference as $reference) {
            try {
                $secret = $this->secrets->open($reference, $owner);
            } catch (SecretUnreadable $unreadable) {
                // The dialog says to replace the link; why the secret is gone stays in the log.
                report($unreadable);

                return new None();
            }

            return $link->release_id
                ->flatMap(ArtifactRelease::findById(...))
                ->map(static fn (ArtifactRelease $release): string => "{$release->origin}/view#{$secret}");
        }

        return $link->secret_reference;
    }
}
