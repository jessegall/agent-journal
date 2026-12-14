<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Terminals\Http\Controllers\ChooseStartMenuController;
use Domain\Terminals\Tests\Concerns\LinksFolders;

#[Tests(ChooseStartMenuController::class)]
final class ChooseStartMenuControllerTest extends EngineTestCase
{
    use LinksFolders;

    private const string START = '/terminal/menus/v1/start';

    public function test_choosing_another_program_shows_that_programs_models(): void
    {
        $key = $this->linkedFolderKey($this->actor());
        $start = $this->withToken($key)->getJson(self::START)->assertOk();

        $list = $this->withToken($key)->postJson(self::START, [
            'version' => '1',
            'screen' => 'start',
            'button' => 'program',
            'values' => $start->json('values'),
        ])->assertSuccessful();

        $this->assertSame('start-choice', $list->json('key'));
        $this->assertSame(['claude', 'codex'], array_column($list->json('sections.1.items'), 'key'));

        $chosen = $this->withToken($key)->postJson(self::START, [
            'version' => '1',
            'screen' => 'start-choice',
            'button' => 'codex',
            'values' => $list->json('values'),
        ])->assertSuccessful();

        $this->assertSame('start', $chosen->json('key'));
        $this->assertSame('codex', $chosen->json('values.program'));
        $this->assertStringStartsWith('gpt-', $chosen->json('values.model'));
    }

    public function test_an_old_choice_that_is_gone_is_explained_and_replaced(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $start = $this->withToken($key)->getJson(self::START.'?program=claude&model=retired-model')->assertOk();

        $this->assertSame('notice', $start->json('sections.1.type'));
        $this->assertNotSame('retired-model', $start->json('values.model'));
    }

    public function test_a_choice_on_a_screen_made_from_what_changed_since_is_refused(): void
    {
        $key = $this->linkedFolderKey($this->actor());
        $start = $this->withToken($key)->getJson(self::START)->assertOk();
        $values = $start->json('values');

        $values['revision'] = str_repeat('0', 64);

        $this->withExceptionHandling();

        $this->withToken($key)->postJson(self::START, [
            'version' => '1',
            'screen' => 'start',
            'button' => 'program',
            'values' => $values,
        ])->assertConflict();
    }

    public function test_an_option_the_list_does_not_offer_is_refused_on_its_field(): void
    {
        $key = $this->linkedFolderKey($this->actor());
        $start = $this->withToken($key)->getJson(self::START)->assertOk();

        $list = $this->withToken($key)->postJson(self::START, [
            'version' => '1',
            'screen' => 'start',
            'button' => 'model',
            'values' => $start->json('values'),
        ])->assertSuccessful();

        $this->withExceptionHandling();

        $this->withToken($key)->postJson(self::START, [
            'version' => '1',
            'screen' => 'start-choice',
            'button' => 'retired-model',
            'values' => $list->json('values'),
        ])->assertUnprocessable()->assertJsonValidationErrors('values.model');
    }

    public function test_start_gives_the_chat_to_start_with_the_choices(): void
    {
        $key = $this->linkedFolderKey($this->actor());
        $start = $this->withToken($key)->getJson(self::START)->assertOk();

        $action = $this->withToken($key)->postJson(self::START, [
            'version' => '1',
            'screen' => 'start',
            'button' => 'start',
            'values' => $start->json('values'),
        ])->assertSuccessful();

        $this->assertSame('start', $action->json('action'));
        $this->assertSame($start->json('values.model'), $action->json('values.model'));
    }
}
