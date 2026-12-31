<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Artifacts\Exceptions\ArtifactRefused;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Models\ArtifactVersion;
use Domain\Screenshots\Contracts\PageSource;
use Domain\Screenshots\Dto\Page;
use Domain\Screenshots\ScreenshotsDomain;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Override;

/**
 * Gives the finished still screens of an artifact the actor may read, as pages to take screenshots of.
 */
#[RequiresOptionalDomain(ScreenshotsDomain::class)]
final readonly class ScreenPages implements PageSource
{
    public function __construct(private ArtifactDisk $disk) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fields(JsonSchema $schema): array
    {
        return [
            'artifact' => $schema->string()->description(__('artifacts.mcp.tools.screenshot.artifact.description')),
            'screen' => $schema->string()->description(__('artifacts.mcp.tools.screenshot.screen.description')),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function pagesOf(Actor $actor, Request $request): array
    {
        if (! $request->filled('artifact')) {
            return [];
        }

        $artifact = Artifact::query()->scopes(['visibleTo' => [$actor]])
            ->whereKey($request->string('artifact')->toString())
            ->option()
            ->getOrThrow(ArtifactRefused::notReadable());

        $version = $artifact->versionNumbered($artifact->version)->getOrThrow(ArtifactRefused::nothingToShow());

        return $this->pagesOfScreens($this->screensAsked($version, $request));
    }

    /**
     * The screens of the version, or the one of the name that is asked.
     *
     * @param  ArtifactVersion  $version
     * @param  Request  $request
     * @return list<ArtifactScreen>
     */
    private function screensAsked(ArtifactVersion $version, Request $request): array
    {
        $screens = ArtifactScreen::query()->forVersion($version->id)->limit(ArtifactLimits::SYSTEM_SCREEN_LIMIT)->get();

        if ($request->filled('screen')) {
            $screens = $screens->where('name', $request->string('screen')->toString());
        }

        if ($screens->isEmpty()) {
            throw ArtifactRefused::nothingToShow();
        }

        return $screens->values()->all();
    }

    /**
     * The page of each screen that is shown; refused while one is still being made.
     *
     * @param  list<ArtifactScreen>  $screens
     * @return list<Page>
     */
    private function pagesOfScreens(array $screens): array
    {
        $pages = [];

        foreach ($screens as $screen) {
            if ($screen->isWaiting()) {
                throw ArtifactRefused::stillBeingMade();
            }

            foreach ($screen->file_digest as $digest) {
                $pages[] = new Page($screen->name, $this->disk->read($digest), $screen->width, $screen->height);
            }
        }

        if ($pages === []) {
            throw ArtifactRefused::nothingToShow();
        }

        return $pages;
    }
}
