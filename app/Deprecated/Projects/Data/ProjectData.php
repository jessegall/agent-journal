<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Data;

use App\Deprecated\Projects\Models\Project;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One project the owner may choose: its id, its key and the label it is shown by.
 *
 * @deprecated
 */
#[TypeScript]
final class ProjectData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $key,
        public readonly string $label,
    ) {}

    /**
     * The project as the owner chooses it, from what the project sends out.
     */
    public static function fromProject(Project $project): self
    {
        return self::from($project->asResource());
    }

    /**
     * Whether another project shows the same label, so a list adds each one's key to its label.
     */
    public function sharesLabelWith(self $other): bool
    {
        return $other->id !== $this->id && $other->label === $this->label;
    }
}
