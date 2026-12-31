<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Attributes\RawData;
use App\Engine\Options\Option;
use Domain\Plugins\Dto\PendingCopy;
use Illuminate\Contracts\Cache\Repository;

/**
 * Keeps the calls that wait for the files of a copy, each by the process that sends them, for a while.
 */
#[RawData('the calls in the cache, which gives plain values back and no objects')]
final readonly class CopyRequests
{
    /**
     * How long a call is kept, in seconds: longer than sending the files and running the tool take together.
     */
    private const int KEPT_SECONDS = 3600;

    public function __construct(private Repository $cache) {}

    /**
     * Keeps the call the process sends the files for.
     */
    public function keep(string $processId, PendingCopy $call): void
    {
        $this->cache->put(self::keyOf($processId), self::valuesOf($call), self::KEPT_SECONDS);
    }

    /**
     * Whether a call waits for the files of the process.
     */
    public function isAwaited(string $processId): bool
    {
        return $this->cache->has(self::keyOf($processId));
    }

    /**
     * The call of the process, which goes on waiting; none when it did not wait.
     *
     * @param  string  $processId
     * @return Option<PendingCopy>
     */
    public function find(string $processId): Option
    {
        return Option::fromValue($this->cache->get(self::keyOf($processId)))->map(self::callOf(...));
    }

    /**
     * The call of the process, which then waits no longer; none when it did not wait.
     *
     * @param  string  $processId
     * @return Option<PendingCopy>
     */
    public function take(string $processId): Option
    {
        return Option::fromValue($this->cache->pull(self::keyOf($processId)))->map(self::callOf(...));
    }

    /**
     * Where the call of the process is kept.
     */
    private static function keyOf(string $processId): string
    {
        return "plugins.copy.{$processId}";
    }

    /**
     * @param  PendingCopy  $call
     * @return array<string, mixed>
     */
    private static function valuesOf(PendingCopy $call): array
    {
        return [
            'pluginId' => $call->pluginId,
            'projectPluginId' => $call->projectPluginId,
            'toolName' => $call->toolName,
            'input' => $call->input,
            'actorId' => $call->actorId,
            'baseFolder' => $call->baseFolder->getOrElse(null),
        ];
    }

    /**
     * @param  array<string, mixed>  $values
     * @return PendingCopy
     */
    private static function callOf(array $values): PendingCopy
    {
        return new PendingCopy(
            $values['pluginId'],
            $values['projectPluginId'],
            $values['toolName'],
            $values['input'],
            $values['actorId'],
            Option::fromValue($values['baseFolder']),
        );
    }
}
