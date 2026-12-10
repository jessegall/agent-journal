<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Machinery;

use App\Http\Navigation\Layout\Data\LayoutMenuGroupData;
use App\Http\Navigation\Layout\Data\LayoutMenuItemData;
use App\Http\Navigation\Layout\Data\MenuRouteData;
use App\Http\Navigation\Layout\Data\RecordMenuReplyData;
use App\Http\Navigation\Layout\Data\RecordMenuTargetData;
use App\Http\Navigation\Support\RecordMenuLoader;
use App\Settings\Enums\ActionMethod;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreatedRecord;
use Domain\Documents\Exceptions\DocumentMissing;
use Domain\Documents\Support\DocumentType;
use Domain\Documents\Tests\TestCase;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * A record's context menu reads on demand for the viewer, here on the Documents pilot: the owner gets the document's
 * groups with links to its numbered pages, while an unknown menu, a record of another type or a document the viewer
 * cannot read is unavailable.
 */
#[TestsMachinery(RecordMenuLoader::class)]
final class RecordMenuLoaderTest extends TestCase
{
    use RefreshHookDatabase;

    private const string MENU = 'documents.document-actions';

    private CreatedRecord $created;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
        $this->created = $this->journal->asOwner(
            new CreateDocumentCommand('Design', 'What we build', "# Design\n\nThe plan.", TestProjectFactory::local()->id),
        )->get();
    }

    public function test_the_owner_reads_the_documents_groups_with_links_to_its_numbered_pages(): void
    {
        $reply = $this->read(self::MENU, DocumentType::linkType(), $this->created->id);
        $items = array_merge(...array_map(fn (LayoutMenuGroupData $group) => $group->items, $reply->menu->groups));
        $routes = array_map(fn (LayoutMenuItemData $item) => $item->operation, $items);
        $hrefs = array_map(fn (MenuRouteData $route) => $route->href, $routes);
        $methods = array_map(fn (MenuRouteData $route) => $route->method, $routes);

        $this->assertSame(['open', 'edit'], array_map(fn (LayoutMenuGroupData $group) => $group->key, $reply->menu->groups));
        $links = route('documents.document-links', ['document' => $this->created->number], false);

        $this->assertContains($links, $hrefs);
        $this->assertContains(ActionMethod::Post, $methods);
    }

    public function test_an_unknown_menu_or_a_record_of_another_type_is_unavailable(): void
    {
        $this->assertThrows(fn () => $this->read('documents.missing', DocumentType::linkType(), $this->created->id), NotFoundHttpException::class);
        $this->assertThrows(fn () => $this->read(self::MENU, 'task', $this->created->id), NotFoundHttpException::class);
    }

    public function test_a_document_the_viewer_cannot_find_is_missing(): void
    {
        $this->assertThrows(
            fn () => $this->read(self::MENU, DocumentType::linkType(), '01jzzzzzzzzzzzzzzzzzzzzzzz'),
            DocumentMissing::class,
        );
    }

    private function read(string $key, string $type, string $id): RecordMenuReplyData
    {
        $target = RecordMenuTargetData::validateAndCreate(['key' => $key, 'type' => $type, 'id' => $id]);

        return $this->app->make(RecordMenuLoader::class)($target);
    }
}
