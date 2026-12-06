<?php

declare(strict_types=1);

namespace Tests\Middleware;

use App\Access\Contracts\OperationRepository;
use App\Access\Exceptions\OperationUnavailable;
use App\Actors\ActorStore;
use App\Bus\CommandMiddleware\ValidateCommand;
use App\Bus\Contracts\CommandBus;
use App\Bus\Exceptions\CommandInputInvalid;
use App\Bus\Exceptions\CommandNotRegistered;
use App\Bus\RefusalMapper;
use App\Bus\RequestKey;
use App\Data\Validation\Rules\OneLineRule;
use App\States\Engine\Enums\RefusalCode;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Tests\Fixtures\Modules\Notes\Commands\CopyLimitNote\CopyLimitNoteCommand;
use Tests\Fixtures\Modules\Notes\Commands\LimitNote\LimitNoteCommand;
use Tests\Fixtures\Modules\Notes\Exceptions\NoteRefused;
use Tests\Support\Bus\RunsModuleCommands;
use Tests\Support\ClearsStartRecords;
use Tests\Support\Entries\Attributes\TestsMiddleware;
use Tests\TestCase;

/**
 * Before any lock, transaction or receipt, a command's input passes the rules its properties declare:
 * bad input never reaches the handler, a null optional field is not checked, and a nested command is checked too.
 */
#[TestsMiddleware(ValidateCommand::class)]
final class ValidateCommandTest extends TestCase
{
    use RunsModuleCommands;

    /**
     * None at the start: the test modules' table is made as a test sets up and emptied when it ends.
     */
    private const array TABLES = [];

    use ClearsStartRecords;

    private const string REFUSED_HEAD = "The input was refused.\ntitle: The title must be one line";

    private const string REVISION_LINE = "\nexpectedRevision: The expected revision field must be at least 1.";

    private const string SECRET_TITLE = "Secret\nnotes";

    private const string TEXT_TOO_LONG = 'text: The text field must not be greater than 5 characters.';

    private const string KEY = '01JD8X0G9M3QZ6V4K2VA1DATE1';

    protected function setUp(): void
    {
        parent::setUp();

        $this->installCommandModules();
        $start = $this->journal->signedStart('Main agent', 'agent');
        $this->journal->actAsAgentIds($start->agent->id, $start->session->id);
    }

    public function test_a_value_over_its_limit_is_refused_before_the_handler(): void
    {
        $this->assertThrows(
            fn () => $this->app->make(CommandBus::class)->run(new LimitNoteCommand('sixsix')),
            CommandInputInvalid::class,
            self::TEXT_TOO_LONG,
        );
        $this->assertSame(0, $this->recordCount());
    }

    public function test_a_value_within_its_limit_runs_unchanged(): void
    {
        $id = $this->app->make(CommandBus::class)->run(new LimitNoteCommand('five5', 'label'))->get();

        $this->assertSame('five5', $this->recordText($id));
    }

    public function test_a_null_optional_field_is_not_checked_and_a_sent_one_is(): void
    {
        $bus = $this->app->make(CommandBus::class);

        $id = $bus->run(new LimitNoteCommand('note'))->get();

        $this->assertSame('note', $this->recordText($id));
        $this->assertThrows(
            fn () => $bus->run(new LimitNoteCommand('note', 'labels')),
            CommandInputInvalid::class,
            'label:',
        );
    }

    public function test_a_nested_command_with_bad_input_fails_its_outer_command(): void
    {
        $this->assertThrows(
            fn () => $this->app->make(CommandBus::class)->run(new CopyLimitNoteCommand('sixsix')),
            CommandInputInvalid::class,
        );
        $this->assertSame(0, $this->recordCount());
    }

    public function test_a_keyed_write_refused_for_its_input_can_be_sent_again_corrected_under_the_same_key(): void
    {
        $this->app->make(RequestKey::class)->set(self::KEY);
        $bus = $this->app->make(CommandBus::class);

        $this->assertThrows(fn () => $bus->run(new LimitNoteCommand('sixsix')), CommandInputInvalid::class);
        $this->assertThrows(
            fn () => $this->app->make(OperationRepository::class)->operation(self::KEY),
            OperationUnavailable::class,
        );

        $id = $bus->run(new LimitNoteCommand('fixed'))->get();

        $this->assertSame('fixed', $this->recordText($id));
    }

    public function test_an_actor_the_command_does_not_admit_gets_its_refusal_before_the_input_is_read(): void
    {
        $run = fn () => $this->app->make(CommandBus::class)->run(new LimitNoteCommand('sixsix'));

        $this->assertThrows(
            fn () => $this->app->make(ActorStore::class)->actAsSystem('test', $run),
            CommandNotRegistered::class,
        );
    }

    public function test_a_refusal_is_a_form_error_on_the_web_and_a_403_on_an_agent_route(): void
    {
        $refusal = 'Notes are closed for now.';
        Route::post('/bus-test/refuse', fn () => throw NoteRefused::because($refusal))
            ->middleware('web');

        $this->from('/somewhere')
            ->post('/bus-test/refuse')
            ->assertRedirect('/somewhere')
            ->assertSessionHasErrors(['command' => $refusal]);
        $this->postJson('/bus-test/refuse')
            ->assertStatus(403)
            ->assertExactJson(['code' => 'note-refused', 'message' => $refusal, 'fields' => []]);
    }

    public function test_the_message_names_each_wrong_field_once_per_line_and_never_its_value(): void
    {
        $message = $this->refusedInput()->getMessage();

        $this->assertStringStartsWith(self::REFUSED_HEAD, $message);
        $this->assertStringContainsString(
            self::REVISION_LINE,
            $message,
        );
        $this->assertStringNotContainsString('Secret', $message);
    }

    public function test_refused_input_is_a_422_with_its_fields_on_a_json_route(): void
    {
        Route::post('/bus-test/invalid-input', fn () => throw $this->refusedInput())->middleware('web');

        $this->postJson('/bus-test/invalid-input', ['title' => self::SECRET_TITLE])
            ->assertStatus(422)
            ->assertJsonPath('code', 'invalid-input')
            ->assertJsonStructure(['fields' => ['title', 'expectedRevision']]);
    }

    public function test_refused_input_is_a_field_error_with_old_input_on_a_page(): void
    {
        Route::post('/bus-test/invalid-input', fn () => throw $this->refusedInput())->middleware('web');

        $this->from('/somewhere')
            ->post('/bus-test/invalid-input', ['title' => self::SECRET_TITLE])
            ->assertRedirect('/somewhere')
            ->assertSessionHasErrors(['title', 'expectedRevision'])
            ->assertSessionHasInput('title', self::SECRET_TITLE);
    }

    public function test_refused_input_is_invalid_input_to_mcp(): void
    {
        $refusal = $this->app->make(RefusalMapper::class)->refusal($this->refusedInput(), 'test', 'id');

        $this->assertSame(RefusalCode::InvalidInput, $refusal->code);
        $this->assertFalse($refusal->code->isRetryable());
    }

    private function refusedInput(): CommandInputInvalid
    {
        $validator = Validator::make(
            ['title' => self::SECRET_TITLE, 'expectedRevision' => 0],
            ['title' => ['string', new OneLineRule()], 'expectedRevision' => ['integer', 'min:1']],
        );
        $validator->passes();

        return CommandInputInvalid::from($validator);
    }
}
