<?php

declare(strict_types=1);

namespace Domain\Artifacts\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What an artifact is: screens of a design, or one page to read.
 */
enum ArtifactType: string
{
    use ComparesSelf;

    case Design = 'design';
    case Report = 'report';

    /**
     * The word for the type in the list.
     */
    public function label(): string
    {
        return __("artifacts.type.{$this->value}");
    }
}
