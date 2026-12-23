<?php

declare(strict_types=1);

namespace App\Engine\Secrets\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class CredentialEraseRequest extends CredentialServiceRequest {}
