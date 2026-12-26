<?php

declare(strict_types=1);

namespace App\Engine\Shell\Listeners;

use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Shell\Jobs\CompareReading;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Has each shell command an agent requests read by the program for hooks as well, while the setting is on.
 */
final readonly class QueueReadingComparison
{
    /**
     * The setting that switches the comparing on.
     */
    public const string SETTING = 'hooks.compare_readings';

    public function __construct(private Settings $settings, private Dispatcher $jobs) {}

    /**
     * Queues the comparison of the command the hook call requests.
     */
    public function handle(HookCalled $call): void
    {
        if (! $call->isToolRequest() || ! $this->settings->switchOf(self::SETTING)) {
            return;
        }

        foreach ($call->shell as $shell) {
            $this->jobs->dispatch(new CompareReading($call->hookId, $shell->command));
        }
    }
}
