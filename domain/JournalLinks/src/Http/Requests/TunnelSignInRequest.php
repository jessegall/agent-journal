<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Requests;

use App\Http\Requests\Concerns\ReadsSignInAnswers;
use Illuminate\Container\Attributes\Scoped;

/**
 * What an owner of the journal filled in to sign in to the service of a tunnel.
 */
#[Scoped]
final class TunnelSignInRequest extends JournalTunnelRequest
{
    use ReadsSignInAnswers;
}
