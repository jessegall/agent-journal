<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Domain\Automation\Data\CheckTriggerData;
use Domain\Automation\Dto\BoundedCheck;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Str;

/**
 * Admits one execution of a command in the same target at a time.
 */
final readonly class CheckExecutions
{
    private const int PRUNE_LIMIT = 50;

    public function __construct(private ConnectionInterface $database) {}

    /**
     * Gives an execution its own attempt, or none while the previous attempt can still run.
     *
     * @param  CheckTriggerData  $check
     * @return Option<string>
     */
    public function reserve(CheckTriggerData $check): Option
    {
        $now = CarbonImmutable::now();
        $fingerprint = $this->fingerprint($check);
        $attempt = (string) Str::ulid();
        $expires = $now->addSeconds(BoundedCheck::RESERVATION_SECONDS_LIMIT);

        $inserted = $this->rows()->insertOrIgnore([
            'fingerprint' => $fingerprint,
            'attempt' => $attempt,
            'expires_at' => $expires,
        ]);

        if ($inserted === 1) {
            return new Some($attempt);
        }

        $replaced = $this->rows()->where('fingerprint', $fingerprint)->where('expires_at', '<=', $now)->update([
            'attempt' => $attempt,
            'expires_at' => $expires,
            'started' => false,
        ]);

        return Option::when($replaced === 1, $attempt);
    }

    /**
     * Begins the reserved execution once and gives its worker a full execution window.
     */
    public function begin(CheckTriggerData $check, string $attempt): bool
    {
        $now = CarbonImmutable::now();
        $fingerprint = $this->fingerprint($check);
        $expires = $now->addSeconds(BoundedCheck::RESERVATION_SECONDS_LIMIT);

        $started = $this->rows()->where('fingerprint', $fingerprint)->where('attempt', $attempt)
            ->where('started', false)->where('expires_at', '>', $now)->update([
                'started' => true,
                'expires_at' => $expires,
            ]);

        return $started === 1;
    }

    /**
     * Ends this execution while leaving a newer attempt in place.
     */
    public function finish(CheckTriggerData $check, string $attempt): void
    {
        $this->rows()->where('fingerprint', $this->fingerprint($check))->where('attempt', $attempt)->delete();
    }

    /**
     * Removes a bounded group of reservations left behind by lost workers.
     */
    public function prune(): void
    {
        $now = CarbonImmutable::now();

        $expired = $this->rows()->where('expires_at', '<=', $now)
            ->oldest('expires_at')->limit(self::PRUNE_LIMIT)->select('fingerprint');

        $this->rows()->where('expires_at', '<=', $now)->whereIn('fingerprint', $expired)->delete();
    }

    /**
     * The target and command of the check, without storing the command itself.
     */
    private function fingerprint(CheckTriggerData $check): string
    {
        $target = $check->targetReference()->toText();

        return hash('sha256', $target."\0".$check->command);
    }

    /**
     * The current execution of each command and target.
     */
    private function rows(): Builder
    {
        return $this->database->table('automation_check_executions');
    }
}
