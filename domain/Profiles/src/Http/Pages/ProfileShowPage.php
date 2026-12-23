<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages;

use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Profiles\Http\Layouts\ProfileShowPageLayout;
use Domain\Profiles\Http\Requests\ProfileShowRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One profile beside the list, without a panel open.
 */
#[TypeScript]
#[Route('/profiles/{profile}', 'profiles.show')]
#[PageRequest(ProfileShowRequest::class)]
final class ProfileShowPage extends ProfileShowPageLayout {}
