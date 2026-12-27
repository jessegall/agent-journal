<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Models;

use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Domain\Toolkits\Tests\Support\SeedsToolkitImages;
use Domain\Toolkits\Tests\Support\UsesTestCatalogues;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ToolkitImage::class)]
final class ToolkitImageTest extends EngineTestCase
{
    use SeedsToolkitEntries;
    use SeedsToolkitImages;
    use UsesTestCatalogues;

    public function test_an_upgrade_gives_what_stands_there_to_the_owner_of_the_journal_and_what_is_shipped_to_nobody(): void
    {
        $owner = $this->actingOwner();

        $this->actor();
        $this->importCatalogue('two-steps');
        $this->createEntry('mine', $this->kitValue(['extra@1']));

        $image = $this->createImage('Web tools');

        foreach (['toolkit_entries', 'toolkit_images'] as $table) {
            Schema::dropColumns($table, ['actor_id']);
        }

        $this->migration()->up();

        $this->assertSame($owner->actorId(), $this->storedImage($image)->ownerActorId()->get());
        $this->assertSame($owner->actorId(), $this->entryWithKey('mine')->ownerActorId()->get());
        $this->assertTrue($this->entryWithKey('demo-kit')->ownerActorId()->isEmpty());
    }

    /**
     * The change of the tables that keeps the owner.
     */
    private function migration(): Migration
    {
        return require dirname(__DIR__, 2).'/database/migrations/2027_02_01_130000_add_owners_to_toolkits.php';
    }
}
