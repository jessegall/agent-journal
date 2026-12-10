<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Sharing;

use App\Deprecated\Access\Dtos\OwnerAuthority;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Contracts\CurrentActorSetter;
use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Bus\RequestKey;
use App\Deprecated\Sharing\Commands\DisableShareGateway\DisableShareGatewayCommand;
use App\Deprecated\Sharing\Commands\RevokeShare\RevokeShareCommand;
use App\Deprecated\Sharing\Enums\GatewayOperationType;
use App\Deprecated\Sharing\Enums\ShareStatus;
use App\Deprecated\Sharing\Events\ShareActivated;
use App\Deprecated\Sharing\Events\ShareRevoked;
use App\Deprecated\Sharing\Models\Share;
use App\Deprecated\Sharing\Models\ShareGatewayConfiguration;
use App\Deprecated\Sharing\Models\ShareGatewayOperation;
use App\Deprecated\Support\Data\RecordIdentity;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\Sharing\FakeShareGateway;
use Tests\Deprecated\Support\TestActorFactory;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;
use Tests\Deprecated\Commands\Sharing\SharingTestCase;

/**
 * A revoke that rolls back raises nothing, and a second revoke of an ended share raises nothing.
 */
#[TestsCommand(RevokeShareCommand::class)]
#[TimeLimit(seconds: 5, reason: 'Its commands commit for real, and it empties nine tables around each test.')]
final class RevokeShareTest extends SharingTestCase
{
    use CommitsHookRecords;

    private const string TRIGGER_REFUSAL = 'refused for the test';

    private const array TABLES = [
        'shell_receipts',
        'share_audits',
        'share_members',
        'share_gateway_operations',
        'shares',
        'share_gateway_endpoints',
        'share_gateway_configurations',
        'share_installations',
        'number_groups',
    ];

    /**
     * Makes the disable fail after it revoked the share and raised ShareRevoked, when it marks its configuration
     * disabled, so its transaction rolls back with the event already raised.
     */
    private const string REFUSE_DISABLE = <<<'SQL'
        CREATE FUNCTION refuse_disable() RETURNS trigger LANGUAGE plpgsql AS $$
        BEGIN
            IF NEW.disabled_at IS NOT NULL AND OLD.disabled_at IS NULL THEN
                RAISE EXCEPTION 'refused for the test';
            END IF;
            RETURN NEW;
        END $$;
        CREATE TRIGGER refuse_disable BEFORE UPDATE ON share_gateway_configurations
            FOR EACH ROW EXECUTE FUNCTION refuse_disable();
        SQL;

    private ShareGatewayConfiguration $configuration;

    private Share $share;

    /**
     * @var list<object>
     */
    private array $received = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
        $this->configuration = $this->journal->gatewayRevision(FakeShareGateway::settings());
        $this->share = $this->grantForADay(TestActorFactory::record('binders.binder', 1), $this->configuration);
        ShareGatewayOperation::create($this->configuration, GatewayOperationType::Open);

        Event::listen([ShareActivated::class, ShareRevoked::class], function (object $event): void {
            $this->received[] = $event;
        });
    }

    public function test_a_rolled_back_revoke_raises_nothing_and_a_second_revoke_raises_nothing(): void
    {
        $database = $this->app->make(ConnectionInterface::class);
        $database->unprepared(self::REFUSE_DISABLE);

        try {
            $this->assertThrows(
                fn () => $this->asOwner(new DisableShareGatewayCommand($this->configuration->id, (string) Str::ulid())),
                QueryException::class,
                self::TRIGGER_REFUSAL,
            );
        } finally {
            $database->unprepared(
                'DROP TRIGGER refuse_disable ON share_gateway_configurations; DROP FUNCTION refuse_disable();',
            );
        }

        $this->assertSame([], $this->received);
        $this->assertSame(ShareStatus::Pending, $this->share->fresh()?->status);

        $this->asOwner(new RevokeShareCommand($this->share->id, (string) Str::ulid()));
        $this->asOwner(new RevokeShareCommand($this->share->id, (string) Str::ulid()));

        $this->assertSame([ShareRevoked::class], array_map(fn (object $event) => $event::class, $this->received));
    }

    public function test_a_granted_share_holds_its_owner_approval_until_it_is_revoked(): void
    {
        $approval = $this->share->approval()->get();
        $owner = ActorReference::of($this->journal->ownerUser());

        $this->assertTrue($approval->approver->isSameAs($owner));
        $this->assertSame($this->share->root->reference(), $approval->subject->reference());
        $this->assertTrue($this->share->isInForce());

        $this->asOwner(new RevokeShareCommand($this->share->id, (string) Str::ulid()));

        $this->assertFalse($this->share->fresh()?->isInForce());
    }

    /**
     * @template TResult
     *
     * @param  Command<TResult>  $command
     * @return TResult
     */
    private function asOwner(Command $command): mixed
    {
        $this->app->forgetScopedInstances();

        $this->app->make(CurrentActorSetter::class)->set(
            ActorReference::of($this->journal->ownerUser()),
            new OwnerAuthority('test'),
        );

        $this->app->make(RequestKey::class)->set((string) Str::ulid());

        return $this->app->make(CommandBus::class)->run($command)->get();
    }

    /**
     * A share the journal's owner granted on the root for a day, kept under the root's reference.
     */
    private function grantForADay(RecordIdentity $root, ShareGatewayConfiguration $configuration): Share
    {
        $name = $root->reference();

        return $this->journal->shareForADay(
            $name,
            $root,
            $configuration,
        )->shareCalled($name);
    }
}
