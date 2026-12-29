<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Artifacts\Models\Artifact;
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
        return once(fn (): Artifact => Artifact::query()->findOrFail($this->recordId()));
    }

    /**
     * The number of the version the page shows: the newest.
     */
    public function versionNumber(): int
    {
        return $this->record()->version;
    }

    /**
     * The number of the screen the query names, from 1; the first when it names none.
     */
    public function screenNumber(): int
    {
        return max(1, $this->integer('screen', 1));
    }

    /**
     * Whether the query names one screen.
     */
    public function namesScreen(): bool
    {
        return $this->query('screen') !== null;
    }

    /**
     * Whether the query asks for every screen in its rows.
     */
    public function isOverview(): bool
    {
        return $this->query('view') === 'screens';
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
