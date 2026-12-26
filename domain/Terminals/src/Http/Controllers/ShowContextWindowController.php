<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Sessions\CompactionWindowReader;
use App\Http\Middleware\ActAsDriverRun;
use Domain\Core\Agents\Contracts\ContextSizeReader;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Tells the launcher of a child agent on the user's machine after how many tokens its next turn compacts the context.
 */
final readonly class ShowContextWindowController
{
    public function __construct(
        private ContextSizeReader $sizes,
        private AccountProviderRegistry $providers,
        private CompactionWindowReader $windows,
    ) {}

    /**
     * The number of tokens as text, or no content when the driver chooses it.
     */
    public function __invoke(Request $request): Response
    {
        $run = ActAsDriverRun::runOf($request);
        $provider = $this->providers->ofDriver($run->driver);
        $window = $this->windows->windowFor($provider, $this->sizes->sizeOfActor($run->actorId));

        if ($window === 0) {
            return new Response(status: Response::HTTP_NO_CONTENT);
        }

        return new Response((string) $window, headers: ['Content-Type' => 'text/plain']);
    }
}
