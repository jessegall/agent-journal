<?php

declare(strict_types=1);

namespace Domain\Notes\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Domains\Attributes\ChildValue;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Notes\Models\Note;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * The changes to a note; a field left out is not changed.
 */
final class UpdateNoteData extends CommandData
{
    /**
     * @param  string|Optional  $title
     * @param  string|Optional  $text
     * @param  Option<string>  $project  the project it goes to; none to leave it where it is
     */
    public function __construct(
        #[Trimmed]
        #[Filled, Max(Note::TITLE_LIMIT)]
        public readonly string|Optional $title = new Optional(),
        #[Trimmed]
        #[Filled, Max(Note::TEXT_LIMIT)]
        public readonly string|Optional $text = new Optional(),
        #[Max(191)]
        #[ChildValue]
        public readonly Option $project = new None(),
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string|Optional  $title
     * @param  string|Optional  $text
     * @param  string|Option<string>|null  $project
     * @return static
     */
    public static function new(
        string|Optional $title = new Optional(),
        string|Optional $text = new Optional(),
        string|Option|null $project = null,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
