<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Skills;

use App\Deprecated\Http\Layouts\Skills\SkillsPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Skills page with no skill chosen: the list alone, its slot showing where to start.
 *
 * @deprecated
 */
#[TypeScript]
final class SkillsIndexPage extends SkillsPageLayout {}
