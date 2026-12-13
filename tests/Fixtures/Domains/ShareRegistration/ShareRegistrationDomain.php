<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\ShareRegistration;

use App\Engine\Domains\DependencyDeclaration;
use App\Deprecated\Domains\Domain;
use App\Deprecated\Records\Contracts\ShareRecordContributor;
use App\Deprecated\Records\Dtos\ShareRecordDefinition;
use App\Deprecated\Sharing\Contracts\ShareGatewayProvider;

final class ShareRegistrationDomain extends Domain implements ShareGatewayProvider, ShareRecordContributor
{
    public function description(): string
    {
        return 'A fixture domain whose records can be shared with their owned notes, through its own fixture gateway.';
    }

    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }

    public function shareRecords(): array
    {
        return [
            new ShareRecordDefinition(
                'share-registration.record',
                SharedRecord::class,
                FixtureShareProvider::class,
                ['share-linked-record'],
            ),
            new ShareRecordDefinition(
                'share-registration.note',
                SharedNote::class,
                FixtureShareProvider::class,
                ['share-note'],
            ),
        ];
    }

    public function shareGateways(): array
    {
        return ['fixture-gateway' => FixtureShareGateway::class];
    }
}
