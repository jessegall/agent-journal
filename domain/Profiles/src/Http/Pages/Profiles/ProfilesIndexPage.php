<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages\Profiles;

use Domain\Profiles\Http\Layouts\Profiles\ProfilesPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Profiles page with no profile chosen: the list alone, its slot showing where to start.
 *
 * @deprecated
 */
#[TypeScript]
final class ProfilesIndexPage extends ProfilesPageLayout {}
