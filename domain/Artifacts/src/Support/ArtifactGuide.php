<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use Domain\Artifacts\Enums\ArtifactType;
use Illuminate\Filesystem\Filesystem;

/**
 * Reads how an artifact of a type is made well, from the files of the domain.
 */
final readonly class ArtifactGuide
{
    public function __construct(private Filesystem $files) {}

    /**
     * The whole guide of the type.
     */
    public function of(ArtifactType $type): string
    {
        return $this->files->get(dirname(__DIR__, 2)."/resources/guides/{$type->value}.md");
    }
}
