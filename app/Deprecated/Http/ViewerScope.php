<?php

declare(strict_types=1);

namespace App\Deprecated\Http;

use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Installation\Contracts\AppContext;
use App\Deprecated\Projects\Contracts\CurrentProject;
use Inertia\ResponseFactory;
use App\Deprecated\Http\ScopeKey;

/**
 * The scope of the request's viewer that once-sent values are keyed by: the installation's host, the deployed asset
 * version, the acting viewer with its authority, and the selected project.
 *
 * @deprecated
 */
final readonly class ViewerScope
{
    private const string GUEST = 'guest';

    public function __construct(
        private AppContext $installation,
        private ResponseFactory $inertia,
        private CurrentActor $actors,
        private CurrentProject $projects,
    ) {}

    public function key(): ScopeKey
    {
        return new ScopeKey([
            $this->installation->host(),
            $this->inertia->getVersion(),
            ...$this->viewer(),
            $this->projects->selection()->key(),
        ]);
    }

    /**
     * The acting viewer and where its authority comes from; a guest is one scope.
     *
     * @return list<string>
     */
    private function viewer(): array
    {
        if (! $this->actors->hasActor()) {
            return [self::GUEST];
        }

        $authority = $this->actors->authority();

        return [$this->actors->actor()->text(), $authority::class, $authority->description()];
    }
}
