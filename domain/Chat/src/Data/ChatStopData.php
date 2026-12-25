<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Http\Actions\ReaderActionAddress;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The way to stop the turn an agent works on: the address it posts to, its word, and whether the stop was requested
 * already.
 */
#[TypeScript]
final class ChatStopData extends JournalData
{
    public function __construct(
        public readonly string $url,
        public readonly string $label,
        public readonly bool $isRequested,
    ) {}

    /**
     * The way to stop the turn the run works on, and none that comes after it.
     */
    public static function ofRun(DriverRunContract $run): self
    {
        $turn = $run->currentTurnId->map(static fn (string $id): array => ['turnId' => $id])->getOrElse([]);
        $url = ReaderActionAddress::of(StopDriverRunCommand::class, $run->id, $turn);

        return new self($url, __('chat.stop.label'), $run->isStopRequested);
    }
}
