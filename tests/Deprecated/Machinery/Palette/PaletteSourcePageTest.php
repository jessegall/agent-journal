<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Palette;

use App\Deprecated\Http\Palette\Data\SearchSourcesInput;
use App\Deprecated\Http\Palette\PaletteSourcePage;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The sources the palette's scope picker offers the owner, before any word is typed and by a prefix.
 */
#[TestsMachinery(PaletteSourcePage::class)]
final class PaletteSourcePageTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_picker_offers_sources_before_a_word_is_typed_and_by_their_prefix(): void
    {
        $this->journal->owner();
        $loader = $this->app->make(PaletteSourcePage::class);

        $all = $loader(SearchSourcesInput::validateAndCreate([]));
        $none = $loader(SearchSourcesInput::validateAndCreate(['prefix' => 'zzqx']));

        $this->assertSame('', $all->prefix);
        $this->assertSame(['zzqx', []], [$none->prefix, $none->sources]);
    }
}
