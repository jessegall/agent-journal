<?php

declare(strict_types=1);

namespace Domain\Secrets\Http\Pages;

use App\Http\Screens\Attributes\Route;
use Domain\Secrets\Http\Layouts\SecretsPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of secrets alone.
 */
#[TypeScript]
#[Route('/secrets', 'secrets.index')]
final class SecretsIndexPage extends SecretsPageLayout {}
