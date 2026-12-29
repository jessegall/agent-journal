<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http;

use App\Http\Contracts\WalledAnswer;
use Illuminate\Http\RedirectResponse;

/**
 * Where a direct visit of a screen goes: the page of its artifact.
 */
final class ScreenRedirect extends RedirectResponse implements WalledAnswer {}
