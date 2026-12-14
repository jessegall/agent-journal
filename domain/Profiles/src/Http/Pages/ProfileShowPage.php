<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages;

use Domain\Profiles\Http\Layouts\ProfileShowPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One profile beside the list, without a panel open.
 */
#[TypeScript]
final class ProfileShowPage extends ProfileShowPageLayout {}
