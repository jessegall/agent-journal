<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A dialog of a page that is more than a form: the name an action opens it by, the component that draws it and the
 * values that component is given beside the page's props, such as the record it shows.
 */
#[TypeScript]
final class PageDialogData extends JournalData
{
    /**
     * @param  string  $name
     * @param  PageComponentData  $component
     * @param  array<string, string>  $values
     */
    public function __construct(
        public readonly string $name,
        public readonly PageComponentData $component,
        public readonly array $values = [],
    ) {}

    /**
     * The dialog of the page drawn by the component, a path from the page's own folder, given the values.
     *
     * @param  class-string  $page
     * @param  string  $component
     * @param  string  $name
     * @param  array<string, string>  $values
     * @return PageDialogData
     */
    public static function onPage(string $page, string $component, string $name, array $values): self
    {
        return new self($name, PageComponentData::ofPage($page, $component), $values);
    }

    /**
     * The dialog drawn by a component of the shared library, a path from resources/js, under its name, given the values.
     *
     * @param  string  $name
     * @param  string  $component
     * @param  array<string, string>  $values
     * @return PageDialogData
     */
    public static function ofCoreComponent(string $name, string $component, array $values = []): self
    {
        $drawnBy = PageComponentData::from([
            'owner' => null,
            'path' => $component,
        ]);

        return new self($name, $drawnBy, $values);
    }
}
