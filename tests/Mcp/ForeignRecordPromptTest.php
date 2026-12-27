<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Authorization\ForeignRecordPrompt;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Commands\ForceAgentCleanUp\ForceAgentCleanUpCommand;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Models\Document;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ForeignRecordPrompt::class)]
final class ForeignRecordPromptTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_a_record_names_who_has_it_and_a_user_once_that_one_is_gone(): void
    {
        $user = $this->actor();
        [, $child] = $this->assignedFamily();
        $other = $this->agentActor();
        $data = CreateDocumentData::new(title: 'Plan', body: 'What we do next.');
        $document = Document::query()->findOrFail($this->dispatch(new CreateDocumentCommand($data))->id);

        $this->assertSame($this->words('owned_by_another', $document, $child), $this->textOf($document, $child));
        $this->assertSame($this->words('owned_by_another', $document, $user), $this->textOf($document, $user));

        $this->dispatch(new ForceAgentCleanUpCommand($child->id));
        $this->dispatch(new DeleteAgentCommand($other->id, DeleteAgentData::new()));

        $this->assertSame($this->words('owner_gone', $document, $child), $this->textOf($document, $child));
        $this->assertSame($this->words('owner_gone', $document, $other), $this->textOf($document, $other));
    }

    /**
     * What the agent reads about the record of the owner.
     */
    private function textOf(RootModel $record, Actor $owner): string
    {
        return $this->app->make(ForeignRecordPrompt::class)->textFor($record, $owner->actorId());
    }

    /**
     * The words of the language file for it.
     */
    private function words(string $key, RootModel $record, Actor $owner): string
    {
        return __("core.policy.{$key}", [
            'record' => RecordReference::of($record)->toText(),
            'owner' => $owner->name(),
        ]);
    }
}
