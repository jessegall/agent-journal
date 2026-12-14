<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying;

use App\Engine\Shell\Classifying\Enums\Action;
use App\Engine\Shell\Parsing\Dtos\Redirect;
use App\Engine\Shell\Parsing\Dtos\ShellLine;
use App\Engine\Shell\Parsing\Enums\Join;

/**
 * Says what a line's own syntax does: its redirects, those of its groups and subshells, and jobs it leaves running in
 * the background.
 */
final readonly class LineSyntax
{
    public function __construct(private RedirectClassifier $redirects) {}

    /**
     * The actions the line's syntax adds to what its segments do.
     *
     * @param  ShellLine  $line
     * @return list<Action>
     */
    public function actionsOf(ShellLine $line): array
    {
        $actions = [];

        foreach ($line->segments as $segment) {
            if ($segment->join->is(Join::Background)) {
                $actions[] = Action::ProcessControl;
            }

            array_push($actions, ...$this->redirectActionsOf($segment->redirects));
        }

        array_push($actions, ...$this->redirectActionsOf($line->compoundRedirects));

        return $actions;
    }

    /**
     * The actions of these redirects.
     *
     * @param  list<Redirect>  $redirects
     * @return list<Action>
     */
    private function redirectActionsOf(array $redirects): array
    {
        $actions = [];

        foreach ($redirects as $redirect) {
            array_push($actions, ...$this->redirects->actionsOf($redirect));
        }

        return $actions;
    }
}
