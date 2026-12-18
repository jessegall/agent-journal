<?php

declare(strict_types=1);

namespace Tests\Http\Menus;

use App\Engine\Domains\DomainRegistry;
use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Documents\DocumentsApi;
use Tests\Fixtures\MenuExtensions\PinRecordMenuExtension;
use Tests\Fixtures\MenuExtensions\PinsDomain;

#[EngineTest(ContextMenuRegistry::class)]
final class ContextMenuRegistryTest extends EngineTestCase
{
    public function test_what_a_domain_adds_stands_in_the_list_menu_and_the_reader_before_delete(): void
    {
        $this->enablePins();

        $actor = $this->actor();
        $document = $this->document();

        $request = MenuRequest::from([
            'key' => RecordMenu::KEY,
            'subject' => "document:{$document->id}",
            'actor' => $actor,
        ]);

        $keys = array_column(
            $this->app->make(ContextMenuRegistry::class)->open($request)->get()->toArray()['groups'],
            'key',
        );

        $this->assertSame(PinRecordMenuExtension::GROUP, $keys[count($keys) - 2]);
        $this->assertSame(MenuGroupData::DELETE, array_last($keys));
        $this->assertNotContains('message-pins', $keys);

        $readerKeys = array_column($this->get("/documents/{$document->id}")->inertiaProps('reader.menu.groups'), 'key');

        $this->assertSame(
            [
                PinRecordMenuExtension::GROUP,
            ],
            array_values(array_intersect($readerKeys, [PinRecordMenuExtension::GROUP])),
        );

        $this->assertSame(MenuGroupData::DELETE, array_last($readerKeys));
    }

    public function test_switched_off_the_domain_adds_nothing(): void
    {
        $actor = $this->actor();
        $document = $this->document();

        $request = MenuRequest::from([
            'key' => RecordMenu::KEY,
            'subject' => "document:{$document->id}",
            'actor' => $actor,
        ]);

        $keys = array_column(
            $this->app->make(ContextMenuRegistry::class)->open($request)->get()->toArray()['groups'],
            'key',
        );

        $this->assertNotContains(PinRecordMenuExtension::GROUP, $keys);
    }

    /**
     * A document to open the menu of.
     */
    private function document(): object
    {
        return $this->domain(DocumentsApi::class)->create(
            title: 'Plan',
            abstract: new Some('What we do next.'),
            body: new Some('# Plan'),
        );
    }

    /**
     * Switches the pins fixture domain on beside the enabled ones.
     */
    private function enablePins(): void
    {
        config(['journal.domains' => [...config('journal.domains'), PinsDomain::class]]);

        $this->app->forgetInstance(DomainRegistry::class);
    }
}
