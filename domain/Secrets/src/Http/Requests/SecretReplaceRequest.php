<?php

declare(strict_types=1);

namespace Domain\Secrets\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class SecretReplaceRequest extends SaveSecretRequest {}
