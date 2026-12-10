<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Layouts\ScriptTemplates;

use App\Deprecated\Http\Dtos\ListSubject;
use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Layouts\ListPage\ListPageLayout;
use App\Deprecated\Http\ListPage\ItemQuery;
use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Http\Pages\ListPage\Concerns\MakesItemsOneByOne;
use App\Deprecated\Http\Pages\ListPage\Data\CreationFieldData;
use App\Deprecated\Http\Pages\ListPage\Data\FormData;
use App\Deprecated\Http\Pages\ListPage\Data\ListPageItemData;
use App\Deprecated\Http\Pages\ListPage\Data\PageActionData;
use App\Deprecated\Http\Pages\ListPage\Data\PageActionSetData;
use App\Deprecated\Http\Pages\ListPage\Data\PageLinkData;
use App\Deprecated\Http\Pages\ListPage\Data\PageNoticeData;
use Domain\Scripts\Data\ScriptExample;
use Domain\Scripts\Data\ScriptTemplateChoice;
use Domain\Scripts\Http\Pages\ScriptTemplates\ScriptExampleShowPage;
use Domain\Scripts\Http\Pages\ScriptTemplates\ScriptTemplateShowPage;
use Domain\Scripts\Http\Requests\Scripts\ScriptTemplatesRequest;
use Domain\Scripts\Models\ScriptTemplate;
use Domain\Scripts\Support\ScriptExampleLibrary;
use Illuminate\Database\Eloquent\Builder;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @extends ListPageLayout<ScriptTemplate|ScriptExample>
 *
 * @deprecated
 */
#[TypeScript]
abstract class ScriptTemplatesPageLayout extends ListPageLayout
{
    use MakesItemsOneByOne;

    public const string COMPONENT = 'scripts/Templates';

    /**
     * The script templates page, with what it reads the templates and examples from.
     */
    public function __construct(
        #[Hidden]
        public readonly ScriptTemplatesRequest $request,
        #[Hidden, FromContainer(ScriptExampleLibrary::class)]
        public readonly ScriptExampleLibrary $examples,
    ) {}

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function title(): string
    {
        return 'Scripts';
    }

    /**
     * @return Builder<ScriptTemplate>|ItemQuery<ScriptTemplate|ScriptExample>
     */
    protected function query(): Builder|ItemQuery
    {
        if ($this->request->showsExamples()) {
            /**
             * @var list<ScriptTemplate|ScriptExample> $examples
             */
            $examples = $this->examples->all();

            return ItemQuery::of($examples);
        }

        return ScriptTemplate::query()->byName();
    }

    protected function views(): array
    {
        $examples = $this->request->showsExamples();

        return [
            new PageLinkData('Saved templates', route('scripts.templates', [], false), ! $examples),
            new PageLinkData('Built-in examples', route('scripts.examples', [], false), $examples),
        ];
    }

    protected function actions(): PageActionSetData
    {
        $action = PageActionData::dialog('Save template', 'new-script', Icon::Add);

        return PageActionSetData::led($action);
    }

    protected function creationForms(): array
    {
        $fields = [
            CreationFieldData::line('name', 'Name'),
            CreationFieldData::text('description', 'Description'),
            CreationFieldData::text('source', 'Script source'),
        ];

        $save = route('scripts.save-template', [], false);

        $form = FormData::forRecord('new-script', 'Save template', $save, $fields, 'Save template', 'Template saved.');

        return [$form->outsideProjects()];
    }

    /**
     * The saved templates follow their changes; the shipped examples never change.
     */
    protected function listSubjects(): array
    {
        if ($this->request->showsExamples()) {
            return [];
        }

        return [ListSubject::of(PageData::Templates)];
    }

    protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::File, 'No scripts here', 'Save a script here or from a profile’s script editor.');
    }

    protected function startNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::File, 'Choose a script', 'Open a template or example to read its source.');
    }

    protected function searchLabel(): null
    {
        return null;
    }

    /**
     * The list row of a saved template or a shipped example.
     */
    protected function itemOf(ScriptTemplate|ScriptExample $script): ListPageItemData
    {
        if ($this->isScriptExample($script)) {
            $choice = ScriptTemplateChoice::ofExample($script);

            return $this->itemFor($choice);
        }

        $resource = $script->asResource();

        return $this->itemFor(ScriptTemplateChoice::from($resource));
    }

    private function itemFor(ScriptTemplateChoice $choice): ListPageItemData
    {
        $address = $this->keepingListQuery($this->addressOf($choice));

        return ListPageItemData::from([
            'key' => $choice->key,
            'label' => $choice->name,
            'line' => $choice->description,
            'href' => $address,
        ]);
    }

    /**
     * The address that opens the template or example beside the list it belongs to.
     */
    private function addressOf(ScriptTemplateChoice $choice): string
    {
        if ($this->request->showsExamples()) {
            return route(ScriptExampleShowPage::ROUTE, ['example' => $choice->key], false);
        }

        return route(ScriptTemplateShowPage::ROUTE, ['template' => $choice->key], false);
    }

    /**

     * @phpstan-assert-if-true ScriptExample $script

     */
    private function isScriptExample(
        ScriptTemplate|ScriptExample $script,
    ): bool {
        return $script instanceof ScriptExample;
    }
}
