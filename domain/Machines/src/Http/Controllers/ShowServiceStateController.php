<?php

declare(strict_types=1);

namespace Domain\Machines\Http\Controllers;

use App\Engine\Secrets\Contracts\SecretStorage;
use Domain\Machines\Data\ServiceStateData;
use Domain\Machines\Http\Requests\ShowServiceStateRequest;
use Domain\Machines\Models\MachineKeys;
use Domain\Machines\Support\ServiceState;
use Illuminate\Http\JsonResponse;

/**
 * Gives the connection service the state with the journal's key, which goes no other way.
 */
final readonly class ShowServiceStateController
{
    public function __construct(private ServiceState $state, private SecretStorage $secrets) {}

    /**
     * The state; without the key while the journal has none.
     */
    public function __invoke(ShowServiceStateRequest $request): JsonResponse
    {
        $state = $this->state->read();
        $keys = MachineKeys::kept();

        foreach ($keys as $held) {
            $secret = $this->secrets->open($held->journal_key_reference, MachineKeys::secretOwner());

            $state = $state->withJournalKey($secret);
        }

        return new JsonResponse($state->toArray());
    }
}
