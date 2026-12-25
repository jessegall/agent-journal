<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The list of branches Git reads of a repository at a Git server.
 */
#[Scoped]
final class GitServerRelayRequest extends RelayGitRequest {}
