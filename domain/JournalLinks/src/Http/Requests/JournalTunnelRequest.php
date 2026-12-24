<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Requests;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A request about the tunnel other journals reach this one through.
 */
abstract class JournalTunnelRequest extends FormRequest
{
    /**
     * Only an owner opens the journal to the outside.
     */
    public function authorize(CurrentActor $current, JournalOwners $owners): bool
    {
        return $owners->includes($current->actor());
    }
}
