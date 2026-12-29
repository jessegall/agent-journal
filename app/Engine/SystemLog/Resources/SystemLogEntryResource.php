<?php

declare(strict_types=1);

namespace App\Engine\SystemLog\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Engine\SystemLog\Data\LoggedExceptionData;
use App\Engine\SystemLog\Enums\LogSeverity;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Something the journal logged, as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class SystemLogEntryResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  LogSeverity  $severity
     * @param  string  $message
     * @param  Option<string>  $source
     * @param  Option<string>  $data
     * @param  Option<LoggedExceptionData>  $exception
     * @param  string  $fingerprint
     * @param  int  $timesLogged
     * @param  Carbon  $lastLoggedAt
     * @param  Carbon  $createdAt
     * @param  list<string>  $loggedTimes
     */
    public function __construct(
        public readonly string $id,
        public readonly LogSeverity $severity,
        public readonly string $message,
        public readonly Option $source,
        public readonly Option $data,
        public readonly Option $exception,
        public readonly string $fingerprint,
        public readonly int $timesLogged,
        public readonly Carbon $lastLoggedAt,
        public readonly Carbon $createdAt,
        public readonly array $loggedTimes,
    ) {}
}
