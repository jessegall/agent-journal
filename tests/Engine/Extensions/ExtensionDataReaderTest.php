<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Extensions\ExtensionDataReader;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ExtensionDataReader::class)]
final class ExtensionDataReaderTest extends EngineTestCase
{
    use SeedsExtensionData;

    public function test_it_counts_the_rows_of_each_extension_table(): void
    {
        $extension = $this->extensionWithData('box', ExtensionFacts::from(['tables' => ['box_things', 'box_labels']]), [
            'box_things' => 2,
            'box_labels' => 1,
        ]);

        $reader = $this->app->make(ExtensionDataReader::class);

        $this->assertSame([$extension->id => [
            'labels' => 1,
            'things' => 2,
        ]], $reader->countsOf([$extension]));
    }
}
