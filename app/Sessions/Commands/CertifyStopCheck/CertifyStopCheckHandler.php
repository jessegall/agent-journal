<?php

declare(strict_types=1);

namespace App\Sessions\Commands\CertifyStopCheck;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Sessions\StopCheckResolver;
use App\Sessions\Models\StopCheck;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;

// ----------[ Scopes ]----------

#[Scoped(StopCheck::class, new PredicateScope('ofStopInAnySession', new Bind('stop')))]

final readonly class CertifyStopCheckHandler implements CommandHandler
{
    /**
     * @param  StopCheckResolver<StopCheck>  $check
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private StopCheckResolver $check,

    ) {}

    public function handle(CertifyStopCheckCommand $command): void
    {
        $stopCheck = $this->check->resolve();

        $stopCheck->certify();
    }
}
