<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Routes\Sharing;

use App\Sharing\Commands\SaveSharePreview\SaveSharePreviewCommand;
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
 * The owner saves the preview of sharing a record with the linked records chosen.
 */
#[TestsRoute('POST', 'sharing.save-share-preview')]
final class SharePreviewControllerSaveSharePreviewPostTest extends GuardedRouteEntryTestCase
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
            ->payload(['selected' => []])
            ->reply(SaveSharePreviewCommand::class, $preview)
            ->expects(SaveSharePreviewCommand::class, [
                'root' => $root,
                'selectedIds' => [],
            ]);
    }
}
