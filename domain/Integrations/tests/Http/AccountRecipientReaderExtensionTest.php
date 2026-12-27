<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Records\RecordReference;
use App\Http\Data\RecordReaderData;
use Domain\Integrations\Http\AccountRecipientReaderExtension;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Domain\Projects\Models\Project;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AccountRecipientReaderExtension::class)]
final class AccountRecipientReaderExtensionTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_an_account_s_reader_names_who_the_account_is_for(): void
    {
        $agent = $this->newActor();
        $account = $this->waitingAccount($agent);
        $record = RecordReference::to(IntegrationAccount::class, $account->id);

        $fields = $this->extend($record)->fields;

        $this->assertSame([__('integrations.account.recipient')], array_column($fields, 'label'));
        $this->assertSame($this->app->make(ActorNameReader::class)->nameOf($agent->actorId()), $fields[0]->value);
    }

    public function test_any_other_record_s_reader_is_left_as_it_is(): void
    {
        $record = RecordReference::to(Project::class, 'project-one');

        $this->assertSame([], $this->extend($record)->fields);
    }

    /**
     * A reader of the record with what the extension adds.
     */
    private function extend(RecordReference $record): RecordReaderData
    {
        $reader = RecordReaderData::titled('Account');

        return $this->app->make(AccountRecipientReaderExtension::class)->addTo($reader, $record);
    }
}
