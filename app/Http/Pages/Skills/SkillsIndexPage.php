<?php

declare(strict_types=1);

namespace App\Http\Pages\Skills;

use App\Http\Layouts\Skills\SkillsPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Skills page with no skill chosen: the list alone, its slot showing where to start.
 *
 * @deprecated
 */
#[TypeScript]
final class SkillsIndexPage extends SkillsPageLayout {}
