<?php

declare(strict_types=1);

namespace Domain\Terminals\Jobs;

use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Domains\FoundByAny;
use App\Engine\Domains\Ids;
use App\Engine\Options\Option;
use Domain\Machines\Contracts\MachinesApi;
use Domain\Machines\MachineFilters;
use Domain\Terminals\Commands\DisconnectChatOfEndedRun\DisconnectChatOfEndedRunCommand;
use Domain\Terminals\Commands\EndQuietTerminalRun\EndQuietTerminalRunCommand;
use Domain\Terminals\Commands\ReportMachineWait\ReportMachineWaitCommand;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\LostPrograms;
use Domain\Terminals\Support\TerminalExpiryClock;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Queue\ShouldQueue;
use stdClass;

/**
 * Ends the run of each connected terminal chat whose driver gave no sign for so long that its terminal is gone, as a
 * crash leaves no hook to end it. A chat that is quiet for less, as during a sleep or without a network, goes on when
 * it is back, unless another program of its machine shows that its own is lost. A start a program took and never made
 * is wanted again.
 */
#[RunEvery(1)]
final class EndQuietTerminalRun implements BusMessage, ShouldQueue
{
    /**
     * The cache key of the last waiting run looked at, while runs are left after it.
     */
    public const string CURSOR_KEY = 'terminals.quiet-machines.after';

    /**
     * The most chats ended, and waiting runs looked at, in one round; the rest follows the next minute.
     */
    private const int ROUND_LIMIT = 100;

    /**
     * Ends the run of each connected terminal that is gone, in one round; the chat goes offline when its run ends.
     */
    public function handle(
        CommandBus $commands,
        TerminalExpiryClock $clock,
        MachinesApi $machines,
        Repository $cache,
        LostPrograms $lost,
    ): void {
        $clock->tick();

        // A program that was just taken on could not call a journal that was away.
        if (! $clock->hasWatchedFor(TerminalChat::FIRST_SIGN_SECONDS)) {
            return;
        }

        $time = now();
        $mayExpire = $clock->mayExpire(false);
        $finds = [
            TerminalChat::query()->silentSinceTakenAt($time)->select('id')->toBase(),
            TerminalChat::query()->quietAt($time)->select('id')->toBase(),
        ];

        if ($mayExpire) {
            $finds[] = TerminalChat::query()->goneAt($time, $clock->mayExpire(true))->select('id')->toBase();
        }

        $quiet = TerminalChat::query();

        FoundByAny::keep($quiet, $finds);

        $chats = $quiet->with('driverRun')->oldest('connected_until')->limit(self::ROUND_LIMIT)->get();

        foreach ($chats as $chat) {
            $isDue = $chat->driverRun->is_ended
                || $chat->isSilentSinceTakenAt($time)
                || ($mayExpire && $chat->isGoneAt($time))
                || $lost->isLost($chat->asResource());

            if ($isDue) {
                $commands->dispatch(self::closingOf($chat));
            }
        }

        if ($mayExpire) {
            $this->reportWaiting($commands, $machines, $cache);
        }
    }

    /**
     * What closes the quiet chat: ending its run, or only disconnecting it when that run has ended already.
     *
     * @param  TerminalChat  $chat
     * @return Command<mixed>
     */
    private static function closingOf(TerminalChat $chat): Command
    {
        // Ending an ended run raises no event, so nothing else would close the chat, and every round would find it.
        if ($chat->driverRun->is_ended) {
            return new DisconnectChatOfEndedRunCommand($chat->id, $chat->driver_run_id);
        }

        return new EndQuietTerminalRunCommand($chat->id);
    }

    /**
     * Reports the runs among the next page of unreported ones whose machine is quiet.
     */
    private function reportWaiting(CommandBus $commands, MachinesApi $machines, Repository $cache): void
    {
        $runs = $this->nextUnreportedRuns($cache);
        $machineIds = array_values(array_unique(array_column($runs, 'machine_id')));

        if ($machineIds === []) {
            return;
        }

        $filters = MachineFilters::quiet()->only($machineIds);
        $quietIds = $machines->findMany($filters, new Ids());

        foreach ($runs as $run) {
            if (in_array($run->machine_id, $quietIds, true)) {
                $commands->dispatch(new ReportMachineWaitCommand($run->id));
            }
        }
    }

    /**
     * The next page of unreported runs, and keeps where the round after it goes on.
     *
     * @param  Repository  $cache
     * @return list<stdClass>
     */
    private function nextUnreportedRuns(Repository $cache): array
    {
        $after = Option::fromValue($cache->get(self::CURSOR_KEY));

        $runs = MachineAgent::query()->usingRoom()->whereNull('wait_reported_at')
            ->afterId($after)
            ->toBase()
            ->limit(self::ROUND_LIMIT)
            ->get(['id', 'machine_id'])
            ->all();

        $runs = array_values($runs);

        if (count($runs) < self::ROUND_LIMIT) {
            $cache->forget(self::CURSOR_KEY);
        } else {
            $cache->forever(self::CURSOR_KEY, array_last($runs)->id);
        }

        return $runs;
    }
}
