<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Domain\Plugins\Dashboards\DashboardButton;
use Domain\Plugins\Dto\ToolOutcome;
use Domain\Plugins\Models\PluginCheckRun;
use Illuminate\Support\Str;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * How the button of a dashboard went that was pressed last.
 */
final class PressedButtonData extends JournalData
{
    /**
     * The seconds after which a tool that says nothing counts as lost. Building the image it runs in can take most of them.
     */
    private const int LOST_SECONDS = 900;

    /**
     * @param  string  $id  of this time it was pressed
     * @param  string  $key  of the button
     * @param  CarbonImmutable  $startedAt
     * @param  Option<string>  $checkRunId  the check it started; none for a tool that only prints
     * @param  Option<string>  $endedAt  none while the tool runs, and for a check
     * @param  Option<string>  $text  what the tool printed, or its errors when it failed
     * @param  bool  $hasFailed
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $key,
        public readonly CarbonImmutable $startedAt,
        public readonly Option $checkRunId,
        public readonly Option $endedAt,
        public readonly Option $text,
        public readonly bool $hasFailed,
    ) {}

    /**
     * The button as it is pressed now, with the check it started.
     *
     * @param  DashboardButton  $button
     * @param  Option<PluginCheckRun>  $run
     * @return self
     */
    public static function now(DashboardButton $button, Option $run = new None()): self
    {
        return self::from([
            'id' => (string) Str::ulid(),
            'key' => $button->key(),
            'startedAt' => CarbonImmutable::now(),
            'checkRunId' => $run->map(static fn (PluginCheckRun $started): string => $started->id),
        ]);
    }

    /**
     * The same once its tool ended with the outcome.
     */
    public function endedWith(ToolOutcome $outcome): self
    {
        return clone ($this, [
            'endedAt' => new Some(CarbonImmutable::now()->toIso8601String()),
            'text' => Option::fromValue($outcome->text),
            'hasFailed' => $outcome->hasFailed,
        ]);
    }

    /**
     * Whether its tool runs now; false for a check, and for a tool that is lost.
     */
    public function isToolRunning(): bool
    {
        $lostBefore = CarbonImmutable::now()->subSeconds(self::LOST_SECONDS);

        return $this->checkRunId->isEmpty()
            && $this->endedAt->isEmpty()
            && $this->startedAt > $lostBefore;
    }
}
