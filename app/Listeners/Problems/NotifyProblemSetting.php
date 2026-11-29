<?php

declare(strict_types=1);

namespace App\Listeners\Problems;

use App\Access\Contracts\JournalAdmission;
use App\Contracts\Events\Listener;
use App\Events\Settings\SettingsChanged;
use App\Events\Web\PageChanged;
use App\Settings\CoreSettings;
use App\Settings\SettingRegistry;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Once the Fix known problems myself setting changes, from Settings or the console in any tab, notifies the owner's
 * pages to read the Problems summary again; every other setting is left to its own page.
 */
final readonly class NotifyProblemSetting implements Listener
{
    public function __construct(
        private JournalAdmission $admission,
        private CoreSettings $core,
        private Dispatcher $events,
    ) {}

    public function handle(SettingsChanged $event): void
    {
        if ($event->owner === SettingRegistry::CORE && $event->key === $this->core->fixKnownProblems->key()) {
            $this->events->dispatch(new PageChanged([$this->admission->owner()->actorId()]));
        }
    }
}
