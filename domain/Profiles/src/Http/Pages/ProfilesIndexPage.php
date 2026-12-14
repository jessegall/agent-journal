<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages;

use App\Http\Screens\Attributes\Route;
use Domain\Profiles\Http\Layouts\ProfilesPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of profiles alone.
 */
#[TypeScript]
#[Route('/profiles', 'profiles.index')]
final class ProfilesIndexPage extends ProfilesPageLayout {}
