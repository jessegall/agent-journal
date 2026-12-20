<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Listeners;

use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\RecordReference;
use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Listeners\LinkNamedDocuments;
use Domain\Documents\Models\Document;
use Domain\Documents\Resources\DocumentResource;

#[ListenerTest(LinkNamedDocuments::class)]
final class LinkNamedDocumentsTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_a_document_named_by_number_reference_or_address_is_mentioned_in_the_chat(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $user = $this->actor();
        $agent = $this->agentOn($this->codexAccount('Agent'));
        $inbox = $inboxes->create(label: 'Talk', members: [$user, $agent]);
        $first = $this->document();
        $second = $this->document();
        $third = $this->document();
        $unnamed = $this->document();
        $address = route('documents.show', $third->id);

        $this->asActor($agent, fn () => $inboxes->send($inbox->id, "Read Document {$first->number} and document:{$second->number}, then {$address}."));
        $this->asActor($agent, fn () => $inboxes->send($inbox->id, "The docker {$unnamed->number} and document 999999."));

        $linked = $this->app->make(LinkReader::class)->idsLinkedTo(RecordReference::to(Agent::class, $agent->id), Document::class);

        $this->assertEqualsCanonicalizing([$first->id, $second->id, $third->id], $linked);
    }

    private function document(): DocumentResource
    {
        return $this->dispatch(new CreateDocumentCommand(CreateDocumentData::new(title: 'Notes')));
    }
}
