<?php

declare(strict_types=1);

namespace Domain\Questions\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * A record a new question, or a new version of one, is to show: the record and the name it is shown under.
 */
final class QuestionShowData extends JournalData
{
    /**
     * The most records one question shows.
     */
    public const int SHOWN_LIMIT = 8;

    /**
     * @param  string  $record  its type and id, such as upload:01J...
     * @param  string  $name
     */
    public function __construct(
        #[Trimmed]
        public readonly string $record,
        #[Trimmed]
        #[Filled, Max(60)]
        public readonly string $name,
    ) {}
}
