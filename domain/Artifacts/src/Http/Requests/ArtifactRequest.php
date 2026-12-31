<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Requests;

use App\Engine\Options\Option;
use App\Http\Requests\OptionalInput;
use App\Http\Requests\RecordRequest;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Models\ArtifactVersion;
use Domain\Artifacts\Support\ArtifactLimits;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request of a page about one artifact.
 */
#[Scoped]
class ArtifactRequest extends RecordRequest
{
    /**
     * The artifact the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): Artifact
    {
        return $this->artifact();
    }

    /**
     * The artifact of the address, whichever version is asked for.
     */
    private function artifact(): Artifact
    {
        return once(fn (): Artifact => Artifact::query()->findOrFail($this->recordId()));
    }

    /**
     * @param  ArtifactVersion  $version
     * @return list<ArtifactScreen>
     */
    private function screensOf(ArtifactVersion $version): array
    {
        return ArtifactScreen::query()->forVersion($version->id)->limit(ArtifactLimits::SYSTEM_SCREEN_LIMIT)->get()
            ->values()->all();
    }

    /**
     * Whether the address names one version, so the page stays on it.
     */
    public function namesVersion(): bool
    {
        return $this->route('version') !== null;
    }

    /**
     * The number of the version the page shows: the newest.
     */
    public function versionNumber(): int
    {
        return $this->artifact()->version;
    }

    /**
     * The version the page shows; none when nothing was published, or it is no longer kept.
     *
     * @return Option<ArtifactVersion>
     */
    public function version(): Option
    {
        return once(fn (): Option => $this->artifact()->versionNumbered($this->versionNumber()));
    }

    /**
     * The screens of that version, in their order.
     *
     * @return list<ArtifactScreen>
     */
    public function screens(): array
    {
        return once(fn (): array => $this->version()->map($this->screensOf(...))->getOrElse([]));
    }

    /**
     * The number of the screen the query names, from 1; the first when it names none.
     */
    public function screenNumber(): int
    {
        return max(1, $this->integer('screen', 1));
    }

    /**
     * Whether the artifact of the address is a design system.
     */
    public function isSystem(): bool
    {
        return $this->record()->type->is(ArtifactType::System);
    }

    /**
     * Whether the query names one screen.
     */
    public function namesScreen(): bool
    {
        return OptionalInput::addressStringOf($this, 'screen')->isDefined();
    }

    /**
     * Whether the query asks for every screen in its rows.
     */
    public function isOverview(): bool
    {
        return OptionalInput::addressStringOf($this, 'view')->select('screens')->isDefined();
    }

    /**
     * The route value that holds the artifact's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'artifact';
    }
}
