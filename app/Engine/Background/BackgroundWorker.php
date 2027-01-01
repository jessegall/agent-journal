<?php

declare(strict_types=1);

namespace App\Engine\Background;

use App\Engine\Background\Contracts\BackgroundWork;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Settings\SettingDeclarationRegistry;
use Closure;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Throwable;

/**
 * Gives the background work of every domain that is switched on its turn. Work that fails is reported and has its next
 * turn, and never holds up the rest.
 */
final class BackgroundWorker
{
    /**
     * The work of the domains, kept from round to round.
     *
     * @var list<BackgroundWork>
     */
    private array $works;

    public function __construct(
        Journal $journal,
        private readonly ExceptionHandler $failures,
        private readonly SettingDeclarationRegistry $settings,
    ) {
        $this->works = $journal->extensions()->implementing(BackgroundWork::class)->make();
    }

    /**
     * One round of all work, with the settings as they are now.
     */
    public function run(): void
    {
        $this->settings->forget();

        $this->each(static function (BackgroundWork $work): void {
            $work->run();
        });
    }

    /**
     * Ends all work.
     */
    public function stop(): void
    {
        $this->each(static function (BackgroundWork $work): void {
            $work->stop();
        });
    }

    /**
     * Does the same with all work, one after the other.
     *
     * @param  Closure(BackgroundWork): void  $do
     */
    private function each(Closure $do): void
    {
        foreach ($this->works as $work) {
            try {
                $do($work);
            } catch (Throwable $failure) {
                $this->failures->report($failure);
            }
        }
    }
}
