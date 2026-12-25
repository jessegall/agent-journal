<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * What Git fetches from a Git server, or pushes to it.
 */
#[Scoped]
final class GitServerTransferRequest extends RelayGitRequest {}
