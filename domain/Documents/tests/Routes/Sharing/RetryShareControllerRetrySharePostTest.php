<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Routes\Sharing;

use App\Sharing\Commands\RetryShare\RetryShareCommand;
use App\Sharing\Enums\ShareStatus;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Sharing\Support\ShareSummary;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Models\Document;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;
use Tests\Support\Sharing\FakeShareGateway;
use Tests\Support\TestProjects;

/**
 * The owner tries opening a failed share again.
 */
#[TestsRoute('POST', 'sharing.retry-share')]
final class RetryShareControllerRetrySharePostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(DocumentsDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $document = $journal->owner()->run(new CreateDocumentCommand('Design', 'The plan.', "# Design\nText.", TestProjects::local()->id));
        $root = Document::query()->findOrFail($document->id)->shareIdentity();
        $configuration = ShareGatewayConfiguration::create(FakeShareGateway::settings());
        $journal->shareForADay('Design', $root, $configuration);
        $share = $journal->shareCalled('Design');

        return RouteCall::as(Caller::User)
            ->parameters(['share' => $share->id])
            ->headers(['Idempotency-Key' => 'share-1'])
            ->reply(RetryShareCommand::class, new ShareSummary($share->id, $share->number, ShareStatus::Active))
            ->expects(RetryShareCommand::class, ['shareId' => $share->id, 'requestKey' => 'share-1']);
    }
}
