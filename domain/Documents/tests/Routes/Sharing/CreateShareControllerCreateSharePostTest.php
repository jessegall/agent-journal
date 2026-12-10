<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Routes\Sharing;

use App\Sharing\Commands\CreateShare\CreateShareCommand;
use App\Sharing\Commands\SaveSharePreview\SaveSharePreviewCommand;
use App\Sharing\Enums\ShareStatus;
use App\Sharing\Support\ShareSummary;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Models\Document;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\Support\Sharing\FakeShareGateway;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * The owner shares a record as the saved preview shows it.
 */
#[TestsRoute('POST', 'sharing.create-share')]
final class CreateShareControllerCreateSharePostTest extends GuardedRouteEntryTestCase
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
        $preview = $journal->run(new SaveSharePreviewCommand($root, [], $configuration->id))->get();

        return RouteCall::as(Caller::User)
            ->parameters(['reference' => "doc {$document->number}"])
            ->headers(['Idempotency-Key' => 'share-1'])
            ->payload(['previewId' => $preview->previewId, 'previewDigest' => $preview->digest])
            ->reply(CreateShareCommand::class, new ShareSummary(
                strtolower((string) Str::ulid()),
                1,
                ShareStatus::Pending,
            ))
            ->expects(CreateShareCommand::class, [
                'previewId' => $preview->previewId,
                'previewDigest' => $preview->digest,
                'requestKey' => 'share-1',
            ]);
    }
}
