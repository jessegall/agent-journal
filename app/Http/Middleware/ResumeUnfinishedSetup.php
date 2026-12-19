<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Setups\Dto\Setup;
use App\Engine\Setups\Models\SetupRun;
use App\Engine\Setups\SetupRegistry;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends a signed-in user whose setup stopped halfway back to the page they reached, so the journal shows its setup
 * pages until each setup is finished or skipped.
 */
final readonly class ResumeUnfinishedSetup
{
    public function __construct(
        private SetupRegistry $setups,
        private CurrentActor $current,
        private Redirector $redirect,
    ) {}

    /**
     * Handles a page of the journal, or sends the user to the setup page they stopped at.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->isAppPage($request) === false) {
            return $next($request);
        }

        $stopped = $this->current->acting()->flatMap($this->stoppedPageOf(...));

        foreach ($stopped as $address) {
            return $this->redirect->to($address);
        }

        return $next($request);
    }

    /**
     * The address of the first setup page the actor stopped at; none when every setup was finished, skipped, never
     * started or reached its last stage.
     *
     * @param  Actor  $actor
     * @return Option<string>
     */
    private function stoppedPageOf(Actor $actor): Option
    {
        foreach ($this->setups->inOrder() as $setup) {
            $run = SetupRun::query()->forActorAndSetup($actor->actorId(), $setup->key)->option();

            foreach ($run as $found) {
                if ($this->hasStoppedHalfway($found, $setup)) {
                    return new Some($setup->hrefOf($found->stage));
                }
            }
        }

        return None::create();
    }

    /**
     * Whether the run is still open, short of the setup's last stage.
     */
    private function hasStoppedHalfway(SetupRun $run, Setup $setup): bool
    {
        return $run->status->isOpen() && $run->stage < $setup->stageCount();
    }

    /**
     * Whether the request is for a page of the journal: a page visit that is no setup page and no signing out.
     */
    private function isAppPage(Request $request): bool
    {
        $matched = $request->route();
        $route = (string) $matched?->getName();
        $isSetup = str_starts_with($route, 'setup') || $route === 'logout';

        return $request->isMethod('GET') && $request->expectsJson() === false && $isSetup === false;
    }
}
