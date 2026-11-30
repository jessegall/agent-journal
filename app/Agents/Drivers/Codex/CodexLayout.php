<?php

declare(strict_types=1);

namespace App\Agents\Drivers\Codex;

use App\Agents\Drivers\Contracts\DriverLayout;
use App\Agents\Drivers\Enums\PauseReason;
use App\Navigation\Enums\NavigationKey;
use App\Terminals\Screens\MarkedRow;
use App\Terminals\Screens\MenuFamily;
use App\Terminals\Screens\OptionList;
use App\Terminals\Screens\ScreenLayout;

/**
 * Codex draws its composer and prompt marker in the alternate buffer, and its menus use the same option marker.
 */
final readonly class CodexLayout implements DriverLayout
{
    /**
     * How long Codex's empty composer holds still before it counts as ready: longer than the pauses of an answer it
     * streams, during which it draws no working line (the recordings measured about half a second).
     */
    private const int STILL_MS = 1_500;

    /**
     * The layout of Codex's terminal, as its recordings measured it.
     */
    public function __invoke(): ScreenLayout
    {
        $options = new OptionList('menu', ['› ']);

        $menu = fn (string $name, PauseReason $hold, string ...$keywords) => MenuFamily::of(
            $name,
            $hold,
            $options,
            ...$keywords,
        );

        return new ScreenLayout(
            buffer: 'alternate',
            composer: new CodexComposer(),
            emptyCursorColumn: CodexComposer::EMPTY_CURSOR_COLUMN,
            composerStillMs: self::STILL_MS,
            menus: [
                // The model-choice capture shows its user ran without the daemon, two rows up from Cancel.
                $menu(
                    'background-server',
                    PauseReason::DriverInput,
                    'background server has incompatible feature settings',
                    'run without daemon this time',
                    'restart with these settings',
                )->answeredWith(str_repeat(NavigationKey::Up->bytes(), 2).NavigationKey::Enter->bytes()),
                $menu(
                    'folder-trust',
                    PauseReason::TrustRequired,
                    'trust this folder',
                    'open restricted',
                    'trust and continue',
                    'folder settings',
                ),
                $menu(
                    'hooks-review',
                    PauseReason::TrustRequired,
                    'hooks need review',
                    'trust all',
                    'continue without trusting',
                ),
                $menu(
                    'sign-in',
                    PauseReason::LoginRequired,
                    'sign in with chatgpt',
                    'device code',
                    'provide your own api key',
                    'welcome to codex',
                ),
                $menu(
                    'update',
                    PauseReason::UpdateRequired,
                    'update now',
                    'skip until next version',
                    'update available',
                ),
                $menu('rate-limit', PauseReason::UsageLimited, 'approaching rate limits', 'keep current model'),
                $menu('question', PauseReason::UserInput, 'question requested', 'none of the above', 'free-form'),
                $menu(
                    'resume-session',
                    PauseReason::UserInput,
                    'resume a previous session',
                    'fork a previous session',
                    'current directory',
                ),
                $menu(
                    'reasoning-picker',
                    PauseReason::UserInput,
                    'select reasoning level',
                    'enter default',
                    's session',
                ),
                $menu(
                    'model-picker',
                    PauseReason::UserInput,
                    'select model and effort',
                    '(current)',
                    'enter select',
                    'esc back',
                ),
                $menu(
                    'approval',
                    PauseReason::PermissionRequired,
                    'would you like to',
                    'yes, proceed',
                    'what to do differently',
                    'grant these permissions',
                    'this host',
                ),
            ],
            others: [
                new MarkedRow('status', [], ['for shortcuts'], 1),
                // While it works Codex keeps its composer open under a line that offers Escape to interrupt, or that
                // names the hook it runs.
                new MarkedRow(ScreenLayout::WORKING, [], ['esc to interrupt']),
                new MarkedRow(ScreenLayout::WORKING, [], ['Running hook']),
            ],
        );
    }
}
