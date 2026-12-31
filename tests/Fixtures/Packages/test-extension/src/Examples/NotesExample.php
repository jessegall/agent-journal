<?php

declare(strict_types=1);

namespace Domain\TestExtension\Examples;

use App\Engine\Data\ExtensionIcon;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\ListLandingData;
use App\Http\Data\ListPageItemData;
use App\Http\Examples\Attributes\ExampleOf;
use App\Http\Examples\ExampleId;
use App\Http\Examples\ListPageExample;
use Domain\TestExtension\Http\Pages\NotesIndexPage;
use Override;

/**
 * The notes page with a few made-up notes.
 */
#[ExampleOf(NotesIndexPage::class)]
final class NotesExample extends ListPageExample
{
    /**
     * The keys of the notes, each with its title in the language file.
     */
    private const array KEYS = ['paint', 'keys', 'hours'];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function items(): array
    {
        return array_map(
            static fn (string $key): ListPageItemData => ListPageItemData::from([
                'key' => ExampleId::of($key),
                'label' => __("test_extension.example.{$key}"),
                'icon' => new ExtensionIcon('test-extension:note'),
            ]),
            self::KEYS,
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function landing(): ListLandingData
    {
        return ListLandingData::from([
            'line' => __('test_extension.way'),
            'sections' => [],
        ]);
    }

    /**
     * None: a note offers nothing in a menu.
     */
    #[Override]
    public function actionsOf(string $key): Option
    {
        return new None();
    }

    /**
     * What the notes page sends beside its list.
     */
    #[Override]
    protected function ownValues(): array
    {
        return ['waitingCount' => 0];
    }
}
