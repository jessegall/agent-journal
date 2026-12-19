<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Models\ToolkitAttempt;
use Domain\Toolkits\Models\ToolkitBuild;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * How the build of an image stands: what it installed, what it left out and what went wrong.
 */
final class ImageBuild extends JournalDto
{
    /**
     * @param  string  $id
     * @param  int  $version
     * @param  BuildStatus  $status
     * @param  list<string>  $finishedSteps  the install steps the newest attempt finished
     * @param  list<string>  $leftOutCommands  the commands of a tool that did not pass its check
     * @param  Option<string>  $problem  what went wrong, of a build that ended without the whole image
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $version,
        public readonly BuildStatus $status,
        public readonly array $finishedSteps,
        public readonly array $leftOutCommands,
        public readonly Option $problem,
    ) {}

    /**
     * How the build stands now.
     */
    public static function fromBuild(ToolkitBuild $build): self
    {
        $finishedSteps = $build->newestAttempt()
            ->map(static fn (ToolkitAttempt $attempt): array => $attempt->steps)
            ->getOrElse([]);

        $problem = Option::when($build->isIncomplete(), $build->problemText(...));

        return new self(
            $build->id,
            $build->version,
            $build->status,
            $finishedSteps,
            $build->leftOutCommands(),
            $problem,
        );
    }
}
