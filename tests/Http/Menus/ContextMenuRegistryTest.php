<?php

declare(strict_types=1);

namespace Tests\Http\Menus;

use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Tests\Fixtures\MenuExtensions\PinRecordMenuExtension;
use Tests\Fixtures\MenuExtensions\PinsDomain;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\OpensRecordMenus;

#[TestSubject(ContextMenuRegistry::class)]
final class ContextMenuRegistryTest extends EngineTestCase
{
    use OpensRecordMenus;

    public function test_what_a_domain_adds_stands_in_the_list_menu_and_the_reader_before_delete(): void
    {
        $this->enablePins();

        $actor = $this->actor();
        $task = $this->task();

        $request = new MenuRequest(RecordMenu::KEY, "task:{$task->id}", $actor);

        $keys = array_column(
            $this->app->make(ContextMenuRegistry::class)->open($request)->get()->toArray()['groups'],
            'key',
        );

        $this->assertSame([PinRecordMenuExtension::GROUP, 'share', MenuGroupData::DELETE], array_slice($keys, -3));
        $this->assertNotContains('message-pins', $keys);

        $readerKeys = array_column($this->menuOn($this->get("/tasks/{$task->id}"))['groups'], 'key');
        $actual = array_values(array_intersect($readerKeys, [PinRecordMenuExtension::GROUP]));

        $this->assertSame(
            [PinRecordMenuExtension::GROUP],
            $actual,
        );

        $this->assertSame(MenuGroupData::DELETE, array_last($readerKeys));
    }

    public function test_switched_off_the_domain_adds_nothing(): void
    {
        $actor = $this->actor();
        $task = $this->task();

        $request = new MenuRequest(RecordMenu::KEY, "task:{$task->id}", $actor);

        $keys = array_column(
            $this->app->make(ContextMenuRegistry::class)->open($request)->get()->toArray()['groups'],
            'key',
        );

        $this->assertNotContains(PinRecordMenuExtension::GROUP, $keys);
    }

    /**
     * A document to open the menu of.
     */
    private function task(): object
    {
        return $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Plan', brief: 'What we do next.')));
    }

    /**
     * Switches the pins fixture domain on beside the enabled ones.
     */
    private function enablePins(): void
    {
        config(['journal.domains' => [...config('journal.domains'), PinsDomain::class]]);

        $this->restartDomains();
    }
}
