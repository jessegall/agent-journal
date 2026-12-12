<?php

declare(strict_types=1);

namespace App\Engine\Testing;

use App\Engine\Drivers\Contracts\HookLog;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Records\Attributes\DecodesAnyJson;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;
use PhpOption\None;

/**
 * The hook calls of a recorded run: each is shown once the recorded terminal has painted the screen it followed, as
 * the real run's hook calls arrived while its program painted.
 */
final class RecordedHookLog implements HookLog
{
    /**
     * @var list<DriverRunHookCallResource>
     */
    private array $released = [];

    /**
     * Shows recorded hook calls, each a JSON line of its number, event and payload.
     *
     * @param  list<string>  $lines
     */
    #[DecodesAnyJson]
    public function release(array $lines): void
    {
        foreach ($lines as $line) {
            $call = json_decode($line, true, flags: JSON_THROW_ON_ERROR);
            $id = "fake-{$call['number']}";
            $this->released[] = new DriverRunHookCallResource($id, $call['number'], $call['event'], $call['payload'], None::create(), ToolType::Other, None::create(), None::create());
        }
    }

    public function callsAfter(string $token, int $number): array
    {
        $after = [];

        foreach ($this->released as $call) {
            $isAfter = $call->number > $number;

            if ($isAfter) {
                $after[] = $call;
            }
        }

        return $after;
    }
}
