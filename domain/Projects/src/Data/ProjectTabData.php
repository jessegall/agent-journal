<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A page a domain has about the project, beside the page of the project itself.
 */
#[TypeScript]
final class ProjectTabData extends JournalData
{
    public function __construct(public readonly string $label, public readonly string $href) {}
}
