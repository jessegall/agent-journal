<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use App\Engine\Domains\Attributes\ChildValue;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * The changes to a project; a field left out is not changed.
 */
final class UpdateProjectData extends JournalData
{
    public function __construct(
        #[Trimmed]
        #[Filled, Max(120)]
        public readonly string|Optional $name = new Optional(),
        #[Max(400)]
        #[ChildValue]
        public readonly string|Optional $folder = new Optional(),
        #[Max(1000)]
        public readonly string|Optional $remote = new Optional(),
    ) {}

    /**
     * The project's files now also live in the repository at the address.
     */
    public static function withRemote(string $remote): self
    {
        return self::from(['remote' => $remote]);
    }

    /**
     * The folder to point the project to; none when it stays where it is.
     *
     * @return Option<string>
     */
    public function givenFolder(): Option
    {
        if ($this->folder instanceof Optional) {
            return None::create();
        }

        return new Some($this->folder);
    }
}
