<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Http\Actions\ReaderActionAddress;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The way to stop the chat's agent while it works: the address that stops its run and the texts of the button and
 * the question that confirms it.
 */
#[TypeScript]
final class ChatStopData extends JournalData
{
    private const string LABEL = 'Stop';

    private const string TITLE = 'Stop the agent?';

    private const string TEXT = 'The agent stops at its next step. What it did so far stays.';

    private const string CONFIRM_LABEL = 'Stop';

    private const string CANCEL_LABEL = 'Keep working';

    public function __construct(
        public readonly string $url,
        public readonly string $label,
        public readonly string $title,
        public readonly string $text,
        public readonly string $confirmLabel,
        public readonly string $cancelLabel,
    ) {}

    /**
     * The way to stop the run.
     */
    public static function ofRun(string $runId): self
    {
        $url = ReaderActionAddress::of(StopDriverRunCommand::class, $runId);

        return new self(
            $url,
            self::LABEL,
            self::TITLE,
            self::TEXT,
            self::CONFIRM_LABEL,
            self::CANCEL_LABEL,
        );
    }
}
