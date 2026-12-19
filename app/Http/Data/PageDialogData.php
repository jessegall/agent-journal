<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A dialog of a page that is more than a form: the reference an action opens it by, the component that draws it and the
 * values that component is given beside the page's props, such as the record it shows.
 */
#[TypeScript]
final class PageDialogData extends JournalData
{
    /**
     * @param  DialogReferenceData  $dialog
     * @param  PageComponentData  $component
     * @param  array<string, string>  $values
     */
    public function __construct(
        public readonly DialogReferenceData $dialog,
        public readonly PageComponentData $component,
        public readonly array $values,
    ) {}

    /**
     * The dialog of the page drawn by the component, a path from the page's own folder, given the values.
     *
     * @param  class-string  $page
     * @param  string  $component
     * @param  DialogReferenceData  $dialog
     * @param  array<string, string>  $values
     * @return PageDialogData
     */
    public static function onPage(string $page, string $component, DialogReferenceData $dialog, array $values): self
    {
        return new self($dialog, PageComponentData::ofPage($page, $component), $values);
    }

    /**
     * The dialog drawn by a component of the shared library, a path from resources/js, given the values.
     *
     * @param  DialogReferenceData  $dialog
     * @param  string  $component
     * @param  array<string, string>  $values
     * @return PageDialogData
     */
    public static function ofCoreComponent(DialogReferenceData $dialog, string $component, array $values = []): self
    {
        $drawnBy = PageComponentData::from(['path' => $component]);

        return new self($dialog, $drawnBy, $values);
    }
}
