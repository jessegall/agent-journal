<?php

declare(strict_types=1);

namespace Domain\Secrets\Http\Pages;

use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Secrets\Http\Layouts\SecretsPageLayout;
use Domain\Secrets\Http\Requests\SecretIndexRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of secrets alone.
 */
#[TypeScript]
#[Route('/secrets', 'secrets.index')]
#[PageRequest(SecretIndexRequest::class)]
final class SecretsIndexPage extends SecretsPageLayout {}
