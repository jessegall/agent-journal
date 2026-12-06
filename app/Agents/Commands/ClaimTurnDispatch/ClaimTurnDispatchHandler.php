<?php

declare(strict_types=1);

namespace App\Agents\Commands\ClaimTurnDispatch;

use App\Agents\Data\TurnDispatchClaim;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Sessions\TurnDispatchResolver;
use App\Sessions\Models\TurnDispatch;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Enums\ReadLock;
use PhpOption\Option;

final readonly class ClaimTurnDispatchHandler implements CommandHandler
{
    /**
     * @param  TurnDispatchResolver<TurnDispatch>  $dispatch
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked(ReadLock::SkipLocked)]
        private TurnDispatchResolver $dispatch,

    ) {}

    /**
     * @return Option<TurnDispatchClaim>
     */
    public function handle(ClaimTurnDispatchCommand $command): Option
    {
        $found = $this->dispatch->nextDue()->optional()->resolve();

        return $found->map(self::claimed(...));
    }

    private static function claimed(TurnDispatch $dispatch): TurnDispatchClaim
    {
        $dispatch->claim();

        return new TurnDispatchClaim($dispatch->id, (string) $dispatch->claim);
    }
}
