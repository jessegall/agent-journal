<?php

declare(strict_types=1);

namespace App\Http\Pages\Publication\Resolvers\Support;

use App\Http\Components\Component\Component;
use App\Http\Components\Notice\Enums\NoticeTone;
use App\Http\Components\Notice\Notice;
use App\Http\Components\Tabs\PublicationTab;
use App\Http\Components\Tabs\Tabs;
use App\Support\VisibilityCheckRunner;
use App\Web\Creation\Exceptions\InvalidSurfacePolicy;

final readonly class PublicationTabReader
{
    public function __construct(private VisibilityCheckRunner $visibility) {}

    /** @param list<PublicationTab> $tabs */
    public function shownFor(array $tabs, string $choice): Component
    {
        $allowed = [];
        $registered = [];

        foreach ($tabs as $tab) {
            if ($tab->key === '' || isset($registered[$tab->key])) {
                throw InvalidSurfacePolicy::at($tab->key, 'A publication needs distinct, nonempty tab keys.');
            }

            $registered[$tab->key] = true;

            if ($this->visibility->allow($tab->checks)) {
                $allowed[$tab->key] = $tab;
            }
        }

        if ($allowed === []) {
            return Notice::from(['key' => 'empty', 'title' => 'Nothing to show.', 'tone' => NoticeTone::Empty]);
        }

        $shown = $allowed[$choice] ?? array_values($allowed)[0];

        return Tabs::from([
            'key' => 'tabs',
            'choices' => array_values(array_map(
                fn (PublicationTab $tab) => [
                    'key' => $tab->key,
                    'label' => $tab->label,
                    'isChosen' => $tab === $shown,
                ],
                $allowed,
            )),
            'shown' => ($shown->read)(),
        ]);
    }
}
