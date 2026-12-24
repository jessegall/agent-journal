<?php

declare(strict_types=1);

namespace App\Engine\Health\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Process\InvokedProcess;
use Illuminate\Process\Factory;

/**
 * Opens the front door of the journal as a browser does, from outside the web app, so a journal that hangs is seen too.
 * It never waits for the answer: while there is none, the time without it counts.
 */
final class FrontDoorProbe
{
    /**
     * The seconds after which a call is given up.
     */
    private const int LIMIT_SECONDS = 60;

    /**
     * What a call prints: the status of the answer and the seconds it took. Without an answer the status is 0.
     */
    private const string REPLY_FORMAT = '%{http_code}:%{time_total}';

    /**
     * The call that waits for its answer.
     *
     * @var Option<InvokedProcess>
     */
    private Option $call;

    private CarbonImmutable $calledAt;

    public function __construct(
        private readonly Factory $processes,
        #[Config('journal.front_door')]
        private readonly string $address,
    ) {
        $this->call = new None();
        $this->calledAt = CarbonImmutable::now();
    }

    /**
     * The seconds the front door took to answer the call before, or takes already, and calls it again once it did; none
     * before its first answer and while nothing stands at the address.
     *
     * @return Option<float>
     */
    public function seconds(): Option
    {
        foreach ($this->call as $call) {
            if ($call->running()) {
                return new Some($this->calledAt->diffInSeconds(CarbonImmutable::now()));
            }

            $this->call();

            return self::secondsIn($call->output());
        }

        $this->call();

        return new None();
    }

    /**
     * Calls the front door.
     */
    private function call(): void
    {
        $limit = (string) self::LIMIT_SECONDS;
        $command = ['curl', '-s', '-o', '/dev/null', '--max-time', $limit, '-w', self::REPLY_FORMAT, $this->address];

        $this->calledAt = CarbonImmutable::now();
        $this->call = new Some($this->processes->newPendingProcess()->forever()->start($command));
    }

    /**
     * The seconds the call took; none when it got no answer.
     *
     * @param  string  $output
     * @return Option<float>
     */
    private static function secondsIn(string $output): Option
    {
        [$status, $seconds] = [...array_map(floatval(...), explode(':', $output)), 0.0, 0.0];

        return Option::when($status > 0, $seconds);
    }
}
