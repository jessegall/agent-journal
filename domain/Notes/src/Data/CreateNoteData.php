<?php

declare(strict_types=1);

namespace Domain\Notes\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Domains\Attributes\ChildValue;
use App\Engine\Options\Option;
use Domain\Notes\Models\Note;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new note is made with.
 */
final class CreateNoteData extends CommandData
{
    /**
     * @param  string  $title
     * @param  string  $text
     * @param  Option<string>  $project  its project, or "none" for no project; none for the one its writer works in
     */
    public function __construct(
        #[Trimmed]
        #[Max(Note::TITLE_LIMIT)]
        public readonly string $title,
        #[Trimmed]
        #[Max(Note::TEXT_LIMIT)]
        public readonly string $text,
        #[Max(191)]
        #[ChildValue]
        public readonly Option $project,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $title
     * @param  string  $text
     * @param  string|Option<string>|null  $project
     * @return static
     */
    public static function new(string $title, string $text, string|Option|null $project = null): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
