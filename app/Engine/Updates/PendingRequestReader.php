<?php

declare(strict_types=1);

namespace App\Engine\Updates;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Updates\Dto\PendingRequest;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Config;

/**
 * Reads a request to the host: the file the journal wrote, or once the updater took it, the updater's report of it.
 */
final readonly class PendingRequestReader
{
    public function __construct(
        private SharedFileReader $shared,
        #[Config('journal.updates.folder')]
        private string $folder,
    ) {}

    /**
     * The request of that name that is not done yet; none when there is none.
     *
     * @param  string  $name
     * @return Option<PendingRequest>
     */
    public function of(string $name): Option
    {
        return $this->written($name)->orElse($this->taken($name));
    }

    /**
     * The request as the journal wrote it.
     *
     * @param  string  $name
     * @return Option<PendingRequest>
     */
    private function written(string $name): Option
    {
        $path = "{$this->folder}/".UpdateFolder::REQUESTS."/{$name}";

        $at = $this->shared->writtenAt($path)->getOrElse(CarbonImmutable::now());

        return $this->shared->textOf($path)
            ->map(trim(...))
            ->flatMap(Option::fromValue(...))
            ->map(static fn (string $text): PendingRequest => new PendingRequest($text, $at));
    }

    /**
     * The request the updater took, reported as its line and the time it took it.
     *
     * @param  string  $name
     * @return Option<PendingRequest>
     */
    private function taken(string $name): Option
    {
        return $this->shared->textOf("{$this->folder}/".UpdateFolder::REPORTS."/taken-{$name}")
            ->flatMap(self::reportedIn(...));
    }

    /**
     * The request a report holds; none for a report that is not whole.
     *
     * @param  string  $report
     * @return Option<PendingRequest>
     */
    private static function reportedIn(string $report): Option
    {
        $words = explode(' ', trim($report));

        if (count($words) !== 2) {
            return new None();
        }

        return new Some(new PendingRequest($words[0], CarbonImmutable::createFromTimestamp((int) $words[1])));
    }
}
