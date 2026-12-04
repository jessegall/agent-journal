<?php

declare(strict_types=1);

namespace App\Http\Pages\ScriptTemplates;

use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ListPage\Concerns\MakesRowsOneByOne;
use App\Http\Pages\ListPage\Data\CreationFieldData;
use App\Http\Pages\ListPage\Data\FormData;
use App\Http\Pages\ListPage\Data\ListPageRowData;
use App\Http\Pages\ListPage\Data\PageActionData;
use App\Http\Pages\ListPage\Data\PageActionSetData;
use App\Http\Pages\ListPage\Data\PageLinkData;
use App\Http\Pages\ListPage\Data\PageNoticeData;
use App\Http\Pages\ListPage\ItemQuery;
use App\Http\Pages\ListPage\ListPage;
use App\Http\Requests\Scripts\ScriptTemplatesRequest;
use App\Scripts\Data\ScriptExample;
use App\Scripts\Data\ScriptTemplateChoice;
use App\Scripts\Models\ScriptTemplate;
use App\Scripts\ScriptExampleLibrary;
use Illuminate\Database\Eloquent\Builder;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @extends ListPage<ScriptTemplate|ScriptExample>
 */
#[TypeScript]
final class ScriptTemplatesPage extends ListPage
{
    use MakesRowsOneByOne;

    public const string COMPONENT = 'scripts/Templates';

    public function __construct(
        #[Resolver(ScriptTemplateReaderResolver::class)]
        public readonly ScriptTemplateReader|Optional $selected,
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

    protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::File, 'No scripts here', 'Save a script here or from a profile’s script editor.');
    }

    protected function startNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::File, 'Choose a script', 'Open a template or example to read its source.');
    }

    protected function selectedKey(): string|null
    {
        if ($this->selected instanceof Optional) {
            return null;
        }

        return $this->selected->key;
    }

    protected function searchLabel(): null
    {
        return null;
    }

    protected function rowOf(ScriptTemplate|ScriptExample $script): ListPageRowData
    {
        if ($script instanceof ScriptExample) {
            $choice = ScriptTemplateChoice::ofExample($script);

            return $this->rowFor($choice);
        }

        $resource = $script->asResource();

        return $this->rowFor(ScriptTemplateChoice::from($resource));
    }

    private function rowFor(ScriptTemplateChoice $choice): ListPageRowData
    {
        $address = $this->keepingListQuery($this->addressOf($choice));

        return new ListPageRowData(key: $choice->key, label: $choice->name, line: $choice->description, href: $address);
    }

    /**
     * The address that opens the template or example beside the list it belongs to.
     */
    private function addressOf(ScriptTemplateChoice $choice): string
    {
        if ($this->request->showsExamples()) {
            return route('scripts.example', ['example' => $choice->key], false);
        }

        return route('scripts.template', ['template' => $choice->key], false);
    }
}
