<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Http\Actions\ReaderActionAddress;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The way to stop the turn an agent works on: the address it posts to, its word, and whether the stop was asked for
 * already.
 */
#[TypeScript]
final class ChatStopData extends JournalData
{
    private const string LABEL = 'Stop';

    public function __construct(
        public readonly string $url,
        public readonly string $label,
        public readonly bool $isRequested,
    ) {}

    /**
     * The way to stop the run.
     */
    public static function ofRun(string $runId, bool $isRequested): self
    {
        $url = ReaderActionAddress::of(StopDriverRunCommand::class, $runId);

        return new self($url, self::LABEL, $isRequested);
    }
}
