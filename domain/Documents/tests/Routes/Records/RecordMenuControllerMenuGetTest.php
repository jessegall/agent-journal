<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Routes\Records;

use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Support\DocumentType;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Entries\RouteEntryTestCase;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\Support\TestProjectFactory;

#[TestsRoute('GET', 'records.menu')]
final class RecordMenuControllerMenuGetTest extends RouteEntryTestCase
{
    public function test_the_read_refuses_invalid_input(): void
    {
        $this->arrangedCall();
        $invalid = RouteCall::as(Caller::User)->headers(['Accept' => 'application/json']);

        $this->send($invalid, Caller::User)->assertUnprocessable();
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(DocumentsDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $document = $journal->owner()->asOwner(new CreateDocumentCommand(
            'Published',
            'Description',
            '# Body',
            TestProjectFactory::local()->id,
        ))->get();

        return RouteCall::as(Caller::User)->query([
            'key' => DocumentsDomain::DOCUMENT_ACTIONS,
            'type' => DocumentType::linkType(),
            'id' => $document->id,
        ])->headers(['Accept' => 'application/json']);
    }
}
