<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Sharing;

use App\Deprecated\Bus\CommandGrammar;
use App\Deprecated\Records\Dtos\ShareRecordDefinition;
use App\Deprecated\Records\Dtos\ShareRelation;
use App\Deprecated\Records\Dtos\ShareRelationSet;
use App\Deprecated\Records\Enums\ShareRelationType;
use App\Deprecated\Sharing\Enums\ShareAuditType;
use App\Deprecated\Sharing\Enums\ShareStatus;
use App\Deprecated\Sharing\Support\Gateways\Data\GatewayConfigurationPin;
use App\Deprecated\Sharing\Support\Gateways\GatewayConfiguration;
use App\Deprecated\Sharing\Support\Gateways\GatewayEndpoint;
use App\Deprecated\Sharing\Support\Gateways\GatewayHealth;
use App\Deprecated\Sharing\Support\Gateways\GatewayOperation;
use App\Deprecated\Sharing\Support\Gateways\GatewaySetupValidator;
use App\Deprecated\Sharing\Support\Share\Data\ShareSelectedTarget;
use App\Deprecated\Sharing\Support\Share\ShareCandidateReader;
use App\Deprecated\Sharing\Support\Share\ShareLinkedCandidate;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\ShareContentRequest;
use App\Deprecated\Support\SharedContent;
use App\Deprecated\Support\ShareRecordCard;
use App\Deprecated\Support\ShareRecordPage;
use App\Deprecated\Support\ShareRelationRequest;
use App\Deprecated\Support\ShareSelection;
use App\Deprecated\Support\ShareTargetRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The sharing values and enums: states answer which are live, terminal or retryable, relation sets are built from
 * their named factories, and every value fits the bus grammar so commands and results may carry it.
 */
final class SharingValuesTest extends TestCase
{
    public function test_live_terminal_and_retryable_states_are_replied_by_the_state(): void
    {
        $live = array_values(array_filter(ShareStatus::cases(), fn (ShareStatus $status) => $status->isLive()));
        $terminal = array_values(array_filter(ShareStatus::cases(), fn (ShareStatus $status) => $status->isTerminal()));
        $retryable = array_values(array_filter(ShareStatus::cases(), fn (ShareStatus $status) => $status->canRetry()));

        $this->assertSame([ShareStatus::Pending, ShareStatus::Active, ShareStatus::Failed], $live);

        $this->assertSame([ShareStatus::Revoked, ShareStatus::Expired], $terminal);

        $this->assertSame([ShareStatus::Pending, ShareStatus::Failed], $retryable);
    }

    public function test_the_ten_audit_types_split_into_reads_and_lifecycle_steps(): void
    {
        $reads = array_values(array_filter(ShareAuditType::cases(), fn (ShareAuditType $type) => $type->isRead()));

        $this->assertCount(10, ShareAuditType::cases());

        $this->assertSame([ShareAuditType::ReadAllowed, ShareAuditType::ReadRefused], $reads);
    }

    public function test_relation_sets_are_built_owned_linked_empty_or_together(): void
    {
        $comments = new ShareRelation('comments', ShareRelationType::Owned, 'share-comment');
        $records = new ShareRelation('records', ShareRelationType::Linked, 'share-linked-record');

        $this->assertEquals([$comments], ShareRelationSet::owned('comments', 'share-comment')->relations);
        $this->assertEquals([$records], ShareRelationSet::linked('records', 'share-linked-record')->relations);
        $this->assertSame([], ShareRelationSet::none()->relations);

        $this->assertEquals(
            [$comments, $records],
            ShareRelationSet::owned('comments', 'share-comment')->with(
                ShareRelationSet::linked('records', 'share-linked-record'),
            )->relations,
        );
    }

    public function test_a_page_of_records_has_more_only_with_a_continuation_and_problems_mean_not_ready(): void
    {
        $this->assertTrue(new ShareRecordPage([], [], 'next')->hasMore());
        $this->assertFalse(new ShareRecordPage([], [])->hasMore());
        $this->assertTrue(GatewaySetupValidator::passed()->isComplete());
        $this->assertFalse(new GatewaySetupValidator(['The tunler program is not installed.'])->isComplete());
        $this->assertTrue(GatewayHealth::healthy()->isHealthy());
        $this->assertFalse(new GatewayHealth(['The probe was redirected.'])->isHealthy());
    }

    /**
     * @return iterable<string, array{class-string}>
     */
    public static function values(): iterable
    {
        foreach ([
            ShareRelation::class,
            ShareRelationSet::class,
            ShareRecordDefinition::class,
            ShareRecordCard::class,
            ShareRecordPage::class,
            ShareCandidateReader::class,
            ShareLinkedCandidate::class,
            ShareSelection::class,
            ShareTargetRequest::class,
            ShareRelationRequest::class,
            ShareContentRequest::class,
            SharedContent::class,
            GatewayConfiguration::class,
            GatewayOperation::class,
            GatewayEndpoint::class,
            GatewaySetupValidator::class,
            GatewayHealth::class,
            GatewayConfigurationPin::class,
            ShareSelectedTarget::class,
        ] as $class) {
            yield class_basename($class) => [$class];
        }
    }

    /**
     * @param  class-string  $class
     */
    #[DataProvider('values')]
    public function test_every_sharing_value_fits_the_bus_grammar(string $class): void
    {
        $grammar = new CommandGrammar(
            static fn (string $name) => preg_match('/Share|Gateway/', class_basename($name)) === 1
                || $name === RecordIdentity::class,
        );

        $this->assertNull($grammar->problemWithProperties($class));
    }
}
