<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class SetupConnectGithubAccountRepositoryChooseRequest extends SetupRepositoryRequest {}
