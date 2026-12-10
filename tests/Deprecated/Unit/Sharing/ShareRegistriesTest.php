<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Sharing;

use App\Deprecated\Records\Dtos\ShareRecordDefinition;
use App\Deprecated\Records\Enums\ShareRelationType;
use App\Deprecated\Sharing\Exceptions\InvalidRecordIdentity;
use App\Deprecated\Sharing\Exceptions\ShareGatewayInvalid;
use App\Deprecated\Sharing\Exceptions\ShareRecordInvalid;
use App\Deprecated\Sharing\Exceptions\UnknownShareGateway;
use App\Deprecated\Sharing\Exceptions\UnknownShareRecordType;
use App\Deprecated\Sharing\Exceptions\UnknownShareRelation;
use App\Deprecated\Sharing\Support\Share\ShareRecordRegistry;
use App\Deprecated\Sharing\Support\ShareGatewayRegistry;
use Tests\Deprecated\Commands\Sharing\SharingTestCase;
use Tests\Fixtures\Domains\DuplicateShareAlias\DuplicateShareAliasDomain;
use Tests\Fixtures\Domains\MissingShareCapability\MissingShareCapabilityDomain;
use Tests\Fixtures\Domains\ShareRegistration\FixtureShareGateway;
use Tests\Fixtures\Domains\ShareRegistration\FixtureShareProvider;
use Tests\Fixtures\Domains\ShareRegistration\SharedRecord;
use Tests\Fixtures\Domains\ShareRegistration\ShareRegistrationDomain;
use Tests\Deprecated\Support\Sharing\RegistersShareDomains;

/**
 * The share registries: domains register shareable record types and gateways when they boot, each alias and key once
 * with a class of the right interface; relations are read and checked once, and an unknown alias, relation or gateway
 * is a named refusal.
 */
final class ShareRegistriesTest extends SharingTestCase
{
    use RegistersShareDomains;

    public function test_a_booted_domain_resolves_its_alias_to_model_provider_and_relation(): void
    {
        $this->registerShareDomain(ShareRegistrationDomain::class);
        $records = $this->app->make(ShareRecordRegistry::class);
        $records->validateRelations();

        $this->assertSame(SharedRecord::class, $records->get('share-registration.record')->modelClass);
        $this->assertInstanceOf(FixtureShareProvider::class, $records->provider('share-registration.record'));
        $this->assertSame(ShareRelationType::Owned, $records->relation('share-registration.record', 'notes')->type);
        $this->assertInstanceOf(FixtureShareGateway::class, $this->app->make(ShareGatewayRegistry::class)->get('fixture-gateway'));
    }

    public function test_a_second_domain_registering_the_same_alias_stops_its_boot(): void
    {
        $this->registerShareDomain(ShareRegistrationDomain::class);

        $this->expectExceptionObject(ShareRecordInvalid::repeated('share-registration.record'));

        $this->registerShareDomain(DuplicateShareAliasDomain::class);
    }

    public function test_a_relation_needing_a_capability_no_record_advertises_is_kept_and_reaches_nothing(): void
    {
        $this->registerShareDomain(MissingShareCapabilityDomain::class);
        $records = $this->app->make(ShareRecordRegistry::class);

        $records->validateRelations();

        $this->assertTrue($records->has('missing-share-capability.record'));
    }

    public function test_a_model_or_provider_of_the_wrong_interface_and_a_bad_alias_are_refused(): void
    {
        $records = $this->app->make(ShareRecordRegistry::class);

        $this->assertThrows(
            fn () => $records->register(
                new ShareRecordDefinition(
                    'tests.thing',
                    FixtureShareProvider::class,
                    FixtureShareProvider::class,
                    [],
                ),
            ),
            ShareRecordInvalid::class,
            ShareRecordInvalid::notShareable('tests.thing', FixtureShareProvider::class)->getMessage(),
        );

        $this->assertThrows(
            fn () => $records->register(
                new ShareRecordDefinition('tests.thing', SharedRecord::class, SharedRecord::class, []),
            ),
            ShareRecordInvalid::class,
            ShareRecordInvalid::notAProvider('tests.thing', SharedRecord::class)->getMessage(),
        );

        $this->assertThrows(
            fn () => $records->register(
                new ShareRecordDefinition('Tests\\Thing', SharedRecord::class, FixtureShareProvider::class, []),
            ),
            InvalidRecordIdentity::class,
        );
    }

    public function test_an_unknown_alias_or_relation_is_a_named_refusal(): void
    {
        $this->registerShareDomain(ShareRegistrationDomain::class);
        $records = $this->app->make(ShareRecordRegistry::class);
        $records->validateRelations();

        $this->assertFalse($records->has('Tests\\Fixtures\\Domains\\ShareRegistration\\SharedRecord'));

        $this->assertThrows(
            fn () => $records->get('Tests\\Fixtures\\Domains\\ShareRegistration\\SharedRecord'),
            UnknownShareRecordType::class,
        );

        $this->assertThrows(
            fn () => $records->relation('share-registration.record', 'shareRelations'),
            UnknownShareRelation::class,
        );

        $this->assertThrows(fn () => $records->relation('share-registration.note', 'notes'), UnknownShareRelation::class);
    }

    public function test_a_gateway_key_is_registered_once_with_a_gateway_class(): void
    {
        $gateways = $this->app->make(ShareGatewayRegistry::class);
        $gateways->register('fixture-gateway', FixtureShareGateway::class);

        $this->assertSame(['tunler', 'ngrok', 'fixture-gateway'], $gateways->keys());

        $this->assertThrows(
            fn () => $gateways->register('fixture-gateway', FixtureShareGateway::class),
            ShareGatewayInvalid::class,
            ShareGatewayInvalid::repeated('fixture-gateway')->getMessage(),
        );

        $this->assertThrows(
            fn () => $gateways->register('record', SharedRecord::class),
            ShareGatewayInvalid::class,
            ShareGatewayInvalid::notAGateway('record', SharedRecord::class)->getMessage(),
        );

        $this->assertThrows(fn () => $gateways->get('carrier-pigeon'), UnknownShareGateway::class);
    }
}
