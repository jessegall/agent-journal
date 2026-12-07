<?php

declare(strict_types=1);

namespace Domain\Scripts\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum TemplateInsertion: string
{
    case Replace = 'replace';
    case Append = 'append';
}
