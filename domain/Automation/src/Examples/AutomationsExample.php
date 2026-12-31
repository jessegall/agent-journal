<?php

declare(strict_types=1);

namespace Domain\Automation\Examples;

use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\ListLandingData;
use App\Http\Data\ListSectionData;
use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use App\Http\Examples\Attributes\ExampleOf;
use App\Http\Examples\Contracts\UsableExample;
use App\Http\Examples\ExampleAddress;
use App\Http\Examples\ExampleId;
use App\Http\Examples\ListPageExample;
use Domain\Automation\Data\AutomationLandingData;
use Domain\Automation\Data\AutomationLimitsData;
use Domain\Automation\Data\AutomationListItemData;
use Domain\Automation\Data\AutomationStartPlaceData;
use Domain\Automation\Data\ChatAutomationHomeData;
use Domain\Automation\Data\ChatAutomationReaderData;
use Domain\Automation\Http\ChatAutomationPage;
use Domain\Automation\Http\Dialogs\UseExampleDialog;
use Domain\Automation\Http\Pages\AutomationShowPage;
use Domain\Automation\Http\Pages\AutomationsIndexPage;
use Domain\Automation\Http\Resolvers\AutomationStartReader;
use Domain\Chat\ChatDomain;
use Override;

/**
 * The automations page with the made-up automations of a bakery, which Use this makes for real.
 */
#[ExampleOf(AutomationsIndexPage::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final class AutomationsExample extends ListPageExample implements UsableExample
{
    /**
     * The key of the chat they stand in.
     */
    private const string PLACE = 'web-shop';

    public function __construct(
        ExampleAddress $address,
        private readonly ExampleAutomationList $automations,
        private readonly AutomationStartReader $starts,
        private readonly DriverRegistry $drivers,
    ) {
        parent::__construct($address);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function useDialog(): DialogReferenceData
    {
        return DialogReferenceData::to(UseExampleDialog::class);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function items(): array
    {
        return array_map(
            static fn (ExampleAutomation $automation): AutomationListItemData => $automation->toItem(self::placeId()),
            $this->automations->all(),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function sections(): array
    {
        return [ListSectionData::from([
            'key' => self::placeId(),
            'label' => __('automation.example_page.place'),
            'total' => count($this->automations->all()),
        ])];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function landing(): ListLandingData
    {
        $place = AutomationStartPlaceData::from([
            'place' => self::placeId(),
            'inboxId' => self::placeId(),
            'label' => __('automation.example_page.place'),
            'mark' => $this->agentMark(),
        ]);

        return new AutomationLandingData($this->starts->startingIn([$place]));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reader(): Option
    {
        return new Some(PageComponentData::ofPage(ChatAutomationPage::class, ChatAutomationPage::READER));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openedPage(): Option
    {
        return new Some(AutomationShowPage::class);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actionsOf(string $key): Option
    {
        return $this->automations->find($key)->map(
            static fn (ExampleAutomation $automation): RecordActionsData => RecordActionsData::from([
                'actions' => [self::openChat()],
                'delete' => $automation->delete(),
            ]),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function openedValues(string $key): array
    {
        return $this->automations->find($key)->map($this->valuesOf(...))->getOrElse([]);
    }

    /**
     * The values of the page of one automation.
     *
     * @param  ExampleAutomation  $automation
     * @return array<string, mixed>
     */
    private function valuesOf(ExampleAutomation $automation): array
    {
        $reader = ChatAutomationReaderData::from([
            'automation' => $automation->toData($this->hrefOf($automation->key)),
            'shownText' => $automation->text(),
            'canChange' => true,
        ]);

        return [
            'automationReader' => $reader->toArray(),
            'automationHome' => $this->homeOf($automation)->toArray(),
            'automationHistory' => $automation->toHistory(),
        ];
    }

    /**
     * What stands around the automation in its reader.
     */
    private function homeOf(ExampleAutomation $automation): ChatAutomationHomeData
    {
        return ChatAutomationHomeData::from([
            'place' => self::placeId(),
            'chat' => __('automation.example_page.place'),
            'chatMark' => $this->agentMark(),
            'readerLabel' => __('automation.page.record', ['number' => $automation->number]),
            'menuLabel' => __('core.page_action.menu_label'),
            'openChat' => self::openChat(),
            'maker' => __('automation.page.made_by_you'),
            'limits' => AutomationLimitsData::from(),
        ]);
    }

    /**
     * The mark of the agent in the chat: that of the first driver there is.
     */
    private function agentMark(): DriverMarkData
    {
        return $this->drivers->markOf($this->drivers->classOf($this->drivers->keys()[0]));
    }

    /**
     * The action that opens the chat.
     */
    private static function openChat(): PageActionData
    {
        return PageActionData::visit(__('automation.page.open_chat'), route('chats.show', self::placeId()));
    }

    /**
     * The id of the chat, which no chat of the journal can have.
     */
    private static function placeId(): string
    {
        return ExampleId::of(self::PLACE);
    }
}
