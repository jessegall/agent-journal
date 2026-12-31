<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * What Git fetches of a repository, or pushes to it.
 */
#[Scoped]
final class GitTransferRequest extends RelayGitRequest {}
