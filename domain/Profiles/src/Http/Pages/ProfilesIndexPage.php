<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages;

use Domain\Profiles\Http\Layouts\ProfilesPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of profiles alone.
 */
#[TypeScript]
final class ProfilesIndexPage extends ProfilesPageLayout {}
