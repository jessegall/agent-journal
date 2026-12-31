<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Shelves;

use Acme\TestLibrary\Shelves\Commands\CreateShelf\CreateShelfCommand;
use Acme\TestLibrary\Shelves\Commands\DeleteShelf\DeleteShelfCommand;
use Acme\TestLibrary\Shelves\Commands\PrintShelfLabels\PrintShelfLabelsCommand;
use Acme\TestLibrary\Shelves\Http\Pages\ShelvesIndexPage;
use Acme\TestLibrary\Shelves\Http\ShelfNavigationSource;
use Acme\TestLibrary\Shelves\Models\Shelf;
use App\Engine\Data\ExtensionIcon;
use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use Override;

/**
 * Shelves of the test library.
 */
#[Registers(
    models: ['test_library_shelf' => Shelf::class],
    commands: [CreateShelfCommand::class, DeleteShelfCommand::class, PrintShelfLabelsCommand::class],
    pages: [ShelvesIndexPage::class],
    extensions: [ShelfNavigationSource::class],
)]
final readonly class ShelvesDomain implements Domain
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('test_library_shelves.domain.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function description(): string
    {
        return __('test_library_shelves.domain.description');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(required: []);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function listeners(): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function routes(): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function settings(): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(new NavigationItem(
            'test-library.shelves',
            __('test_library_shelves.navigation.label'),
            new ExtensionIcon('test-library:shelf'),
        ));
    }
}
