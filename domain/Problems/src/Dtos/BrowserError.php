<?php

declare(strict_types=1);

namespace Domain\Problems\Dtos;

use App\Bus\Support\Validation\ValidationOnRead;
use Carbon\CarbonImmutable;
use Domain\Problems\Commands\RecordBrowserError\RecordBrowserErrorCommand;
use Domain\Problems\Data\ProblemObservation;
use Domain\Problems\Data\ProblemSubject;
use Domain\Problems\Enums\ProblemReason;
use Domain\Problems\Enums\ProblemSeverity;
use Domain\Problems\Enums\ProblemType;
use Illuminate\Support\Str;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Dto;

/**
 * An error the app's own scripts raised in the owner's browser: its message and the script and line it came from.
 */
#[ValidationOnRead]
final class BrowserError extends Dto
{
    /**
     * The most characters an error's message holds.
     */
    public const int MESSAGE_CHARACTER_LIMIT = 2000;

    /**
     * The most characters an error's source holds.
     */
    public const int SOURCE_CHARACTER_LIMIT = 500;

    /**
     * The most characters of the message the problem's title shows, within the change log's label.
     */
    public const int TITLE_CHARACTER_LIMIT = 150;

    public const string ADVICE = 'Open the page in the browser and read the error with its stack in the console.';

    public function __construct(
        #[Required, Max(self::MESSAGE_CHARACTER_LIMIT)]
        public readonly string $message,
        #[Required, Max(self::SOURCE_CHARACTER_LIMIT)]
        public readonly string $source,
    ) {}

    public function command(): RecordBrowserErrorCommand
    {
        return new RecordBrowserErrorCommand($this);
    }

    /**
     * The problem this error is: one subject per message and source, so the same error seen again is the same problem.
     */
    public function observedAt(CarbonImmutable $now): ProblemObservation
    {
        $title = Str::limit($this->message, self::TITLE_CHARACTER_LIMIT);

        return new ProblemObservation(
            subject: $this->subject(),
            severity: ProblemSeverity::Error,
            source: "Browser · {$this->source}",
            since: $now,
            title: $title,
            reasonCode: ProblemReason::BrowserError,
            reason: $this->message,
            advice: self::ADVICE,
            command: null,
            targetRelease: null,
        );
    }

    private function subject(): ProblemSubject
    {
        $fingerprint = hash('sha256', "{$this->message}\n{$this->source}");

        return new ProblemSubject(ProblemType::BrowserError, $fingerprint);
    }
}
