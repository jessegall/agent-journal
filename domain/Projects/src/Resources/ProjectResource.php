<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Engine\Data\JournalResource;
use App\Http\Pages\Contracts\CreatedNotice;
use Override;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A project as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ProjectResource extends JournalResource implements CreatedNotice
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $name,
        public readonly string $folder,
    ) {}

    /**
     * What the user reads once the project is created.
     */
    #[Override]
    public function createdNotice(): string
    {
        return __('projects.resource.created_notice', ['number' => $this->number]);
    }

    /**
     * What the user reads once the project's link line is ready.
     */
    public function linkLineNotice(): string
    {
        return __('projects.resource.link_line_notice', ['number' => $this->number]);
    }
}
