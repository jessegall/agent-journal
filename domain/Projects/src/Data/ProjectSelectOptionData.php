<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One value of a choice of a project.
 */
#[TypeScript]
final class ProjectSelectOptionData extends JournalData
{
    public function __construct(public readonly string $value, public readonly string $label) {}
}
