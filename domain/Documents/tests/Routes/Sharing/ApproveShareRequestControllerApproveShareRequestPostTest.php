<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Routes\Sharing;

use App\Sharing\Commands\ApproveShareRequest\ApproveShareRequestCommand;
use App\Sharing\Commands\RequestShare\RequestShareCommand;
use App\Sharing\Commands\SaveSharePreview\SaveSharePreviewCommand;
use App\Sharing\Enums\ShareStatus;
use App\Sharing\Models\Share;
use App\Sharing\Support\ShareSummary;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Models\Document;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\Support\Sharing\FakeShareGateway;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * The owner approves an agent's request to share a record.
 */
#[TestsRoute('POST', 'sharing.approve-share-request')]
final class ApproveShareRequestControllerApproveShareRequestPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(DocumentsDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $document = $journal->owner()->run(new CreateDocumentCommand('Design', 'The plan.', "# Design\nText.", TestProjectFactory::local()->id))->get();
        $root = Document::query()->findOrFail($document->id)->shareIdentity();
        $configuration = $journal->gatewayRevision(FakeShareGateway::settings());
        $start = $journal->signedStart('Writer');

        $journal->actAsAgentIds($start->agent->id, $start->session->id)
            ->run(new RequestShareCommand($root, 'request-1'));

        $journal->actAs('Owner');
        $share = Share::query()->sole();
        $preview = $journal->run(new SaveSharePreviewCommand($root, [], $configuration->id))->get();

        return RouteCall::as(Caller::User)
            ->parameters(['share' => $share->id])
            ->headers(['Idempotency-Key' => 'share-1'])
            ->payload(['previewId' => $preview->previewId, 'previewDigest' => $preview->digest])
            ->reply(ApproveShareRequestCommand::class, new ShareSummary(
                $share->id,
                $share->number,
                ShareStatus::Active,
            ))
            ->expects(ApproveShareRequestCommand::class, [
                'shareId' => $share->id,
                'previewId' => $preview->previewId,
                'previewDigest' => $preview->digest,
                'requestKey' => 'share-1',
            ]);
    }
}
