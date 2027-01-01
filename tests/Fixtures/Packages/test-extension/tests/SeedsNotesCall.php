<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Plans\Contracts\PlansApi;
use Domain\Plans\PlansDomain;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\ProjectFilters;
use Domain\Projects\ProjectsDomain;
use Domain\TestExtension\Commands\CreateTestNote\CreateTestNoteCommand;
use Domain\TestExtension\Data\CreateNoteData;
use Domain\TestExtension\Listeners\KeepProgramAllowance;
use Domain\TestExtension\Models\Note;
use Domain\Toolkits\Commands\ImportToolkitCatalogue\ImportToolkitCatalogueCommand;
use Domain\Toolkits\ToolkitsDomain;
use Illuminate\Contracts\Foundation\Application;
use Override;
use Tests\Support\Extensions\SeedsExtensionRecords;

/**
 * What the walk cannot make up: a chat and its agent, a plan and an approval, by the input of each command and page,
 * and the programs of the built-in catalog.
 */
#[RequiresOptionalDomain(PlansDomain::class)]
#[RequiresOptionalDomain(ProjectsDomain::class)]
#[RequiresOptionalDomain(ToolkitsDomain::class)]
final readonly class SeedsNotesCall implements SeedsExtensionRecords
{
    /**
     * {@inheritDoc}
     *
     * A key such as input:SomeCommand gives the values the walk runs that command with.
     */
    #[Override]
    public function seed(Application $app): array
    {
        $commands = $app->make(CommandBus::class);
        $viewer = $app->make(CurrentActor::class)->actor();
        $chat = $app->make(InboxesApi::class)->findFirst(InboxFilters::forActor($viewer)->withMembers())->get();
        $agent = $app->make(AgentsApi::class)->findFirst(AgentFilters::forActors(...$chat->memberActorIds()))->get();
        $project = $app->make(ProjectsApi::class)->findFirst(ProjectFilters::all())->get();
        $plans = $app->make(PlansApi::class);
        $note = $commands->dispatch(new CreateTestNoteCommand(CreateNoteData::new('Read me')));

        $plan = $plans->write($agent->actorId, 'Read', 'The notes.', $project->id, [
            [
                'title' => 'Read',
                'goal' => 'Read.',
                'tasks' => [[
                    'title' => 'Read it',
                    'brief' => 'Read.',
                ]],
            ],
        ]);

        // A new journal has no programs until the catalog of the release is imported.
        $commands->dispatch(new ImportToolkitCatalogueCommand());

        // The walk runs this command too, but a program can only be added once a user switched this on.
        $commands->dispatch(new UpdateSettingCommand(KeepProgramAllowance::SETTING, true));

        // A plan the walk can make wait for the user again, by taking its yes back.
        $approval = $plans->approveAhead(RecordReference::to(Note::class, $note->id));
        $ahead = [
            'approvalId' => $approval,
            'subject' => RecordReference::to(Note::class, $note->id),
        ];

        $plans->write($agent->actorId, 'Read again', 'The notes.', $project->id, [
            [
                'title' => 'Read',
                'goal' => 'Read.',
                'tasks' => [[
                    'title' => 'Read it',
                    'brief' => 'Read.',
                ]],
            ],
        ], ahead: new Some($ahead));

        $inputs = [
            'PlanNotesReadingCommand' => [
                'agent' => $agent->actorId,
                'project' => $project->id,
            ],
            'ExtendNotesReadingCommand' => [
                'plan' => $plan->id,
                'project' => $project->id,
            ],
            'AllowNotesReadingCommand' => ['note' => $note->id],
            'ForbidNotesReadingCommand' => ['approval' => $approval],
            'NoteWaitingTasksCommand' => ['agent' => $agent->actorId],
            'TryNotesAgentStartCommand' => [
                'actor' => $agent->actorId,
                'chat' => $chat->id,
            ],
            'RequestNotesProgramCommand' => [
                'actor' => $agent->actorId,
                'program' => 'rg',
            ],
            'POST test-notes/roles' => [
                'name' => 'Editor',
                'driver' => new ClaudeAccountProvider()->key(),
                'model' => new ClaudeAccountProvider()->models()->cheapest()->key(),
                'brief' => 'Edit the notes.',
            ],
        ];

        $values = ['test-notes/chats/{chat}' => $chat->id];

        foreach ($inputs as $name => $input) {
            $values["input:{$name}"] = json_encode($input, JSON_THROW_ON_ERROR);
        }

        return $values;
    }
}
