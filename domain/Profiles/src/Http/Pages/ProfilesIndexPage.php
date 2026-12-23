<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages;

use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Profiles\Http\Layouts\ProfilesPageLayout;
use Domain\Profiles\Http\Requests\ProfileIndexRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of profiles alone.
 */
#[TypeScript]
#[Route('/profiles', 'profiles.index')]
#[PageRequest(ProfileIndexRequest::class)]
final class ProfilesIndexPage extends ProfilesPageLayout {}
