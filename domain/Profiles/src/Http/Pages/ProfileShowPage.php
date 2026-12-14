<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages;

use App\Http\Screens\Attributes\Route;
use Domain\Profiles\Http\Layouts\ProfileShowPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One profile beside the list, without a panel open.
 */
#[TypeScript]
#[Route('/profiles/{profile}', 'profiles.show')]
final class ProfileShowPage extends ProfileShowPageLayout {}
