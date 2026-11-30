<?php

declare(strict_types=1);

namespace App\Http\View\Projects;

use App\Connections\ConnectedProjects;
use App\Connections\Exceptions\ServerOriginInvalid;
use App\Http\Requests\Connections\ConnectProjectRequest;
use App\Http\View\Settings\ConnectionsView;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Connected projects on its own page: the connected projects Settings shows, or why they cannot be read, and the page
 * of this journal that opened it, which Back leads to.
 */
#[TypeScript]
final class ConnectPage extends Data
{
    /** The path on this journal that opened the page, or '' for none. */
    public readonly string $returnAddress;

    public readonly Lazy|ConnectionsView $connections;

    public function __construct(
        // ----------[ Dependencies ]----------

        #[Hidden, FromContainer(ConnectedProjects::class)]
        public readonly ConnectedProjects $projects,
        #[Hidden, FromContainer(ConnectProjectRequest::class)]
        public readonly ConnectProjectRequest $request,
    ) {
        $this->returnAddress = $this->request->returnAddress();
        $this->connections = Lazy::closure(fn () => $this->resolveConnections());
    }

    // ----------[ Resolvers ]----------

    private function resolveConnections(): ConnectionsView
    {
        try {
            return new ConnectionsView(
                $this->projects->read($this->request->cursors(), $this->request->repositoryQuery()),
                null,
            );
        } catch (ServerOriginInvalid $invalid) {
            return new ConnectionsView(null, $invalid->getMessage());
        }
    }
}
