<?php

declare(strict_types=1);

namespace App\Http\Menus;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Setups\Dto\Setup;
use App\Engine\Setups\Enums\SetupRunStatus;
use App\Engine\Setups\Models\SetupRun;
use App\Engine\Setups\SetupRegistry;
use App\Http\Data\PageActionData;
use App\Http\Menus\Contracts\ContextMenu;
use App\Http\Menus\Contracts\LazyMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use Override;

/**
 * The menu of one setup: Start, Continue or Restart for the actor's run through it, the same as its row's buttons; none
 * for a setup that does not exist.
 */
final readonly class SetupMenu implements ContextMenu, LazyMenu
{
    /**
     * The key.
     */
    public const string KEY = 'setup';

    public function __construct(private SetupRegistry $setups) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return self::KEY;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function open(MenuRequest $request): Option
    {
        return $this->setups->find($request->subject)->map(static fn (Setup $setup): MenuData => self::ofSetup($setup, $request->actor));
    }

    /**
     * The mark of the setup's menu.
     */
    public static function markOf(string $setupKey): string
    {
        return self::KEY.'/'.$setupKey;
    }

    /**
     * The actor's run through the setup, or one not started yet.
     */
    public static function runOf(Setup $setup, Actor $actor): SetupRun
    {
        $actorId = (string) $actor->getKey();
        $run = SetupRun::query()->forActorAndSetup($actorId, $setup->key)->option();

        return $run->getOrCall(static fn (): SetupRun => SetupRun::notStarted($actorId, $setup->key));
    }

    /**
     * What the viewer can do with the setup: start or continue it, and restart it once started.
     *
     * @param  Setup  $setup
     * @param  SetupRun  $run
     * @return list<PageActionData>
     */
    public static function actionsOf(Setup $setup, SetupRun $run): array
    {
        $actions = self::leadingActionsOf($setup, $run);

        if ($run->status->isNot(SetupRunStatus::NotStarted)) {
            $restartHref = route('setups.update', ['setup' => $setup->key, 'change' => 'restart']);

            $actions[] = PageActionData::post(__('core.pages.settings.setups_index.actions_of.label.restart'), $restartHref);
        }

        return $actions;
    }

    /**
     * The actions a setup's item shows as buttons: start it, or continue it while it is under way.
     *
     * @param  Setup  $setup
     * @param  SetupRun  $run
     * @return list<PageActionData>
     */
    public static function leadingActionsOf(Setup $setup, SetupRun $run): array
    {
        $start = PageActionData::visit(__('core.pages.settings.setups_index.actions_of.label.start'), $setup->hrefOf(1));
        $continue = PageActionData::visit(__('core.pages.settings.setups_index.actions_of.label.continue'), $setup->hrefOf($run->stage));

        return match ($run->status) {
            SetupRunStatus::NotStarted, SetupRunStatus::Skipped => [$start],
            SetupRunStatus::Completed => [],
            SetupRunStatus::InProgress, SetupRunStatus::Restarted => [$continue],
        };
    }

    /**
     * The menu of the setup for the actor's run.
     */
    private static function ofSetup(Setup $setup, Actor $actor): MenuData
    {
        $actions = self::actionsOf($setup, self::runOf($setup, $actor));

        return MenuData::forSubject(self::KEY, $setup->key, [MenuGroupData::ofActions('setup', $actions)]);
    }
}
