<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Settings;

use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Records\Models\SettingsRecord;
use App\Deprecated\Settings\Data\SettingsChange;
use Closure;
use PhpOption\Option;
use Throwable;

/**
 * Runs settings commands, writes the Reviews settings document straight to its record around them, and expects a
 * command refused.
 */
trait ChangesReviewsSettings
{
    /**
     * @param  Command<SettingsChange>  $command
     */
    private function runCommand(Command $command): SettingsChange
    {
        return $this->app->make(CommandBus::class)->run($command)->get();
    }

    /**
     * @param  class-string<Throwable>  $refusal
     * @param  Command<mixed>  $command
     */
    private function assertRefused(string $refusal, Command $command): void
    {
        try {
            $this->runCommand($command);
            $this->fail(sprintf('The command was not refused with %s.', $refusal));
        } catch (Throwable $thrown) {
            $this->assertInstanceOf($refusal, $thrown);
        }
    }

    private function storeDirectly(Closure $change): void
    {
        $existing = Option::fromValue(SettingsRecord::query()->ownedBy('Reviews')->first());
        $record = $existing->getOrCall(fn (): SettingsRecord => SettingsRecord::create('Reviews'));
        $record->revise($change($record->document));
    }
}
