<?php

declare(strict_types=1);

namespace App\Mcp\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\NotRegex;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The id of a question and the agent's answer to it, one line.
 */
final class ConfirmData extends JournalData
{
    public const int ANSWER_MINIMUM = 10;

    public const int ANSWER_LIMIT = 240;

    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Min(self::ANSWER_MINIMUM), Max(self::ANSWER_LIMIT), NotRegex('/[\r\n]/')]
        public readonly string $answer,
    ) {}
}
