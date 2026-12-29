<?php

declare(strict_types=1);

namespace Domain\Artifacts\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What an artifact is: screens of a design, one page to read, or a design system.
 */
enum ArtifactType: string
{
    use ComparesSelf;

    case Design = 'design';
    case Report = 'report';
    case System = 'system';

    /**
     * The name of the file the still screen of the name is made of.
     */
    public function sourceOfScreen(string $name): string
    {
        if ($this !== self::System) {
            return "screens/{$name}.html";
        }

        if (str_ends_with($name, '.html')) {
            return $name;
        }

        return "components/{$name}/preview.html";
    }

    /**
     * Whether its screens take the width of whoever reads them, and are not one size of their own.
     */
    public function isAsWideAsItsReader(): bool
    {
        return $this !== self::Design;
    }

    /**
     * The word for the type in the list.
     */
    public function label(): string
    {
        return __("artifacts.type.{$this->value}");
    }
}
