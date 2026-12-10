<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands\Sharing;

use App\Access\AccessConfiguration;
use App\Access\Exceptions\StackLockTimedOut;
use App\Sharing\Commands\ReadShare\ReadShareCommand;
use App\Sharing\Enums\ShareAuditType;
use App\Sharing\Enums\ShareStatus;
use App\Sharing\Models\Share;
use App\Sharing\Models\ShareAudit;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Sharing\Support\Gateways\Data\GatewayConfigurationPin;
use App\Sharing\Support\ReadPermitIssuer;
use App\Sharing\Support\Share\ShareGrant;
use App\Sharing\Support\Share\ShareToken;
use App\Sharing\Support\SharedPage;
use App\Support\Data\RecordIdentity;
use App\Support\StackOperationDeadline;
use Carbon\CarbonImmutable;
use Domain\Comments\Models\Comment;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Models\Document;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Deprecated\Commands\Sharing\SharingTestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\TestActorFactory;
use Tests\Deprecated\Support\TestProjectFactory;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;
use Throwable;

/**
 * One public read of a shared document: an active share reads its record and a page of comments, and audits it; an
 * expired share or lapsed grant is refused and audited, a nested read is refused, and a read waits for a revoke. How
 * linked records read is proven on a test domain in SharedPageLinkedShareReadsTest.
 */
#[TestsCommand(ReadShareCommand::class)]
#[TimeLimit(seconds: 10, reason: 'It commits real bus reads and empties fourteen tables around each test.')]
final class ReadShareTest extends SharingTestCase
{
    use CommitsHookRecords;

    private const string BODY = <<<'TEXT'
        # Goal
        Ship it.

        TEXT;

    private const array TABLES = [
        'share_audits',
        'share_members',
        'shares',
        'share_gateway_configurations',
        'links',
        'comments',
        'document_closes',
        'document_drafts',
        'reports',
        'document_revisions',
        'documents',
        'number_groups',
    ];

    private Document $document;

    private ShareGatewayConfiguration $configuration;

    /**
     * Documents, whose records these reads share.
     */
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(DocumentsDomain::class);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();

        $project = TestProjectFactory::local()->id;
        $this->journal->asOwner(new CreateDocumentCommand('Design', 'What we build', self::BODY, $project));

        $this->document = Document::query()->where('number', 1)->sole();

        $this->configuration = $this->journal->gatewayRevision(
            new GatewayConfigurationPin('press', '1.0.0', 'example.test', 'https://share.example.test', 8100, []),
        );
    }

    public function test_an_active_share_reads_its_record_and_audits_the_read(): void
    {
        $token = $this->activeShare($this->document->shareIdentity(), CarbonImmutable::now()->addDay());

        $page = $this->read($token);

        $this->assertTrue($page->isAllowed);

        $this->assertSame(
            [
                'Design',
                '1',
                self::BODY,
            ],
            [$page->title, $page->publicationVersion, $page->body],
        );

        $this->assertSame([ShareAuditType::ReadAllowed], $this->auditTypes());
    }

    public function test_a_head_read_carries_no_body(): void
    {
        $token = $this->activeShare($this->document->shareIdentity(), CarbonImmutable::now()->addDay());

        $this->assertSame('', $this->read($token, isHead: true)->body);
    }

    public function test_an_expired_share_and_a_lapsed_grant_are_refused_and_audited(): void
    {
        $expired = $this->activeShare($this->document->shareIdentity(), CarbonImmutable::now()->subMinute());
        $this->assertFalse($this->read($expired)->isAllowed);

        $current = $this->activeShare($this->document->shareIdentity(), CarbonImmutable::now()->addDay());
        $this->app->instance(AccessConfiguration::class, TestActorFactory::accessSettings(8));
        $refused = $this->read($current);

        $this->assertFalse($refused->isAllowed);
        $this->assertSame('', $refused->body);

        $this->assertSame([ShareAuditType::ReadRefused, ShareAuditType::ReadRefused], $this->auditTypes());
    }

    public function test_comments_page_through_a_signed_cursor(): void
    {
        $token = $this->activeShare($this->document->shareIdentity(), CarbonImmutable::now()->addDay());
        $this->insertComments(60);

        $first = $this->read($token);
        $second = $this->read($token, cursor: $first->nextCursor);

        $this->assertCount(50, $first->children);
        $this->assertNotNull($first->nextCursor);
        $this->assertCount(10, $second->children);
        $this->assertNull($second->nextCursor);
    }

    public function test_a_read_nested_in_another_transaction_is_refused_before_anything_is_read(): void
    {
        $token = $this->activeShare($this->document->shareIdentity(), CarbonImmutable::now()->addDay());

        $this->assertThrows(fn () => DB::transaction(fn () => $this->read($token)), Throwable::class);
        $this->assertSame([], $this->auditTypes());
    }

    public function test_a_read_waits_for_a_revoke_holding_the_share_and_is_refused_once_it_committed(): void
    {
        $token = $this->activeShare($this->document->shareIdentity(), CarbonImmutable::now()->addDay());
        $shareId = Share::query()->sole()->id;
        config(['database.connections.revoker' => config('database.connections.'.config('database.default'))]);
        $revoker = DB::connection('revoker');
        $revoker->beginTransaction();

        try {
            Share::on('revoker')->whereKey($shareId)->locked()->sole();
            $this->app->instance(StackOperationDeadline::class, new StackOperationDeadline(500));

            $this->assertThrows(fn () => $this->read($token), StackLockTimedOut::class);

            Share::on('revoker')->whereKey($shareId)->update(
                [
                    'status' => ShareStatus::Revoked->value,
                    'token_ciphertext' => null,
                    'terminal_at' => CarbonImmutable::now(),
                ],
            );

            $revoker->commit();
        } finally {
            if ($revoker->transactionLevel() > 0) {
                $revoker->rollBack();
            }

            DB::purge('revoker');
        }

        $this->app->forgetScopedInstances();
        $after = $this->read($token);

        $this->assertFalse($after->isAllowed);
        $this->assertSame('', $after->body);
    }

    private function activeShare(RecordIdentity $root, CarbonImmutable $expiresAt): string
    {
        $token = ShareToken::generate();

        $share = Share::create(
            $root,
            TestProjectFactory::localOwner(),
            $expiresAt,
            new ShareGrant(
                $this->journal->ownerUser()->id,
                $this->configuration->id,
                $this->configuration->configuration_version,
                $token,
            ),
        );

        $share->status = ShareStatus::Active;
        $share->save();

        return $token->token;
    }

    private function read(
        string $token,
        string $path = '',
        string|null $cursor = null,
        bool $isHead = false,
    ): SharedPage {
        $permit = $this->app->make(ReadPermitIssuer::class)->issue($token);

        return $this->journal->asSystem(
            new ReadShareCommand($permit->reference, $path, $cursor, $isHead),
            'share read',
        )->get();
    }

    /**
     * @return list<ShareAuditType>
     */
    private function auditTypes(): array
    {
        return array_values(
            ShareAudit::query()->orderBy('created_at')->orderBy('id')->get()->map(
                fn (ShareAudit $audit) => $audit->type,
            )->all(),
        );
    }

    private function insertComments(int $count): void
    {
        $now = CarbonImmutable::now();
        $records = [];

        for ($position = 0; $position < $count; $position++) {
            $records[] = [
                'id' => strtolower((string) Str::ulid()),
                'target_type' => Document::linkType(),
                'target_id' => $this->document->id,
                'author_type' => 'user',
                'author_id' => $this->journal->ownerUser()->id,
                'body' => "Comment {$position}",
                'submission_key' => "key-{$position}",
                'submission_hash' => str_repeat('a', 64),
                'created_at' => $now->addSeconds($position),
            ];
        }

        Comment::query()->insert($records);
    }
}
