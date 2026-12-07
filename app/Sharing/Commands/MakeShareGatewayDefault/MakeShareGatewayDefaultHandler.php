<?php

declare(strict_types=1);

namespace App\Sharing\Commands\MakeShareGatewayDefault;

use App\Bus\Attributes\Atomic;
use App\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Sharing\Commands\RecordShareAudit\RecordShareAuditCommand;
use App\Sharing\Commands\Support\MovesGatewayDefault;
use App\Sharing\Commands\Support\SharingCommandHandler;
use App\Sharing\Enums\ShareAuditType;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Sharing\Models\ShareInstallation;
use App\Sharing\Support\ShareGatewayRegistry;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Generator;
use Illuminate\Support\Collection;

// ----------[ Scopes ]----------

#[Scoped(ShareGatewayConfiguration::class, new PredicateScope('enabled'))]

// ----------[ Attributes ]----------

#[Atomic]

/**
 * Under the installation lock, moves the default to the revision once its gateway is set up, and audits the change;
 * a revision that is the default already changes nothing.
 */
final readonly class MakeShareGatewayDefaultHandler extends SharingCommandHandler
{
    use MovesGatewayDefault;

    /**
     * @param  ShareGatewayConfigurationResolver<ShareGatewayConfiguration>  $configuration
     * @param  ShareGatewayConfigurationResolver<Collection<int, ShareGatewayConfiguration>>  $previousDefaults
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private ShareGatewayConfigurationResolver $configuration,

        #[Resolve(Resolve::COLLECTION), Lock]
        #[Scoped([new PredicateScope('defaultOtherThan', new Bind('configurationId'))])]
        private ShareGatewayConfigurationResolver $previousDefaults,

        // ----------[ Dependencies ]----------

        private ShareGatewayRegistry $gateways,

    ) {}

    /**
     * @return Generator<int, RecordShareAuditCommand, null, void>
     */
    public function handle(MakeShareGatewayDefaultCommand $command): Generator
    {
        ShareInstallation::create();

        $this->moveDefault($this->configuration->resolve(), $this->previousDefaults->resolve());

        yield new RecordShareAuditCommand(ShareAuditType::GatewayChanged, 'default');
    }
}
