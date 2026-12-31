<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Contracts\ToolIndex;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\Data\ToolConditionData;
use App\Engine\States\Data\ToolRuleData;
use App\Mcp\Attributes\AlwaysAvailable;
use App\Mcp\Attributes\RunsShellCommand;
use App\Mcp\Attributes\StartsAgent;
use Domain\Profiles\Attributes\PlainFolders;
use Domain\Profiles\Attributes\ProjectFolders;
use Illuminate\Container\Container;
use Illuminate\Support\Arr;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\AcceptedIf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What an agent of the profile may use. An empty list allows everything of its sort, but an empty list of addresses
 * opens none.
 */
#[TypeScript]
final class ProfileAccessData extends JournalData
{
    /**
     * The types of the tools of a driver, without the one that starts a child agent, which has rules of its own.
     */
    private const array DRIVER_TYPES = [
        ToolType::Read,
        ToolType::Web,
        ToolType::Write,
        ToolType::Shell,
        ToolType::Skill,
        ToolType::Other,
    ];

    /**
     * @param  list<ToolType>  $tools  what the driver's own tools may do
     * @param  list<string>  $journalTools  names of the journal's tools, such as scripts_update
     * @param  list<string>  $folders  the folders whose files it may change, from the root of the project
     * @param  bool  $canStartAgents  whether its agents may start a child agent of the journal
     * @param  bool  $canStartNativeAgents  whether its agents may start a child agent of their own driver, which needs the journal's too
     * @param  array<string, list<string>>  $grants  what it may use of other parts of the journal, by the key of the grant
     * @param  list<ProfileAddressData>  $addresses  what it may reach besides the web
     * @param  bool  $canOpenAddresses  whether its agents may open addresses for profiles, which only a user turns on
     * @param  bool  $onlyReads  whether its agents change no file but temporary ones, so they need no copy of a project
     * @param  bool  $onlyCommits  whether the only commands its agents run in the shell are git add and git commit
     */
    public function __construct(
        public readonly array $tools = [],
        public readonly array $journalTools = [],
        #[PlainFolders]
        #[ProjectFolders]
        public readonly array $folders = [],
        #[AcceptedIf('canStartNativeAgents', true)]
        public readonly bool $canStartAgents = false,
        public readonly bool $canStartNativeAgents = false,
        public readonly array $grants = [],
        #[DataCollectionOf(ProfileAddressData::class)]
        public readonly array $addresses = [],
        public readonly bool $canOpenAddresses = false,
        public readonly bool $onlyReads = false,
        public readonly bool $onlyCommits = false,
    ) {}

    /**
     * What a new profile starts with on the page: it uses everything, and starts no other agent.
     */
    public static function ofNewProfile(): self
    {
        return self::from();
    }

    /**
     * What a profile starts with whose agents change no file.
     */
    public static function ofReader(): self
    {
        return self::from(['onlyReads' => true]);
    }

    /**
     * The same access with these grants.
     *
     * @param  array<string, list<string>>  $grants
     * @return self
     */
    public function withGrants(array $grants): self
    {
        return clone ($this, ['grants' => $grants]);
    }

    /**
     * The same access with the addresses of the other one.
     */
    public function withAddressesOf(self $other): self
    {
        return clone ($this, ['addresses' => $other->addresses]);
    }

    /**
     * The same access, opening addresses only when the other one does.
     */
    public function withAddressPermissionOf(self $other): self
    {
        return clone ($this, ['canOpenAddresses' => $other->canOpenAddresses]);
    }

    /**
     * The same access with these addresses added to its own.
     *
     * @param  list<ProfileAddressData>  $addresses
     * @return self
     */
    public function withAddedAddresses(array $addresses): self
    {
        $added = ProfileAddressData::without($addresses, $this->addresses);

        return clone ($this, ['addresses' => [...$this->addresses, ...$added]]);
    }

    /**
     * Whether it names grants, and others than the other access has.
     */
    public function namesOtherGrantsThan(self $other): bool
    {
        return $this->grants !== [] && $this->grants !== $other->grants;
    }

    /**
     * Each address with its port, such as 203.0.113.7:22.
     *
     * @return list<string>
     */
    public function addressLabels(): array
    {
        return ProfileAddressData::labelsOf($this->addresses);
    }

    /**
     * What is chosen of the grant with the key, also while no agent can use it.
     *
     * @param  string  $key
     * @return list<string>
     */
    public function chosenOf(string $key): array
    {
        return Option::fromArraysValue($this->grants, $key)->getOrElse([]);
    }

    /**
     * The refusal of native agents on a profile without journal child agents, in the profile's words.
     *
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return ['canStartAgents.accepted_if' => __('profiles.refused.journal_required')];
    }

    /**
     * Whether an agent of the profile may use a project's own Docker: it may write anywhere in the project and run
     * commands, with nothing taken away.
     */
    public function allowsDocker(): bool
    {
        return ! $this->onlyReads
            && $this->folders === []
            && $this->refusalOfTool(ToolType::Write)->isEmpty()
            && $this->refusalOfTool(ToolType::Shell)->isEmpty()
            && $this->refusalOfMarkedTool(RunsShellCommand::class)->isEmpty();
    }

    /**
     * Whether an agent of the profile opens web pages with its driver's own tools.
     */
    public function allowsWeb(): bool
    {
        return $this->isAllowed(ToolType::Web);
    }

    /**
     * The rules for the tools the profile does not allow, each with its reason.
     *
     * @param  bool  $isContained  whether the agent works in its own container
     * @return list<ToolRuleData>
     */
    public function toolRules(bool $isContained = false): array
    {
        $starters = self::toolIndex()->namesWith(StartsAgent::class);
        $rules = [];

        foreach ($this->dispatchRefusal(true) as $reason) {
            $rules[] = ToolRuleData::deny(ToolConditionData::ofTypes(ToolType::Agent), $reason);
        }

        foreach ($this->dispatchRefusal(false) as $reason) {
            array_push($rules, ...ToolRuleData::denyJournalTools($starters, $reason));
        }

        return [
            ...$rules,
            ...$this->journalToolRules($starters),
            ...$this->typeRules(),
            ...$this->readingRules($isContained),
            ...$this->committingRules(),
            ...$this->folderRules(),
        ];
    }

    /**
     * What an agent that only reads is told when it tries to change something.
     */
    private static function readingRefusal(): string
    {
        return __('profiles.prompts.only_reads');
    }

    /**
     * The rules that keep every file as it is, for the tools that write and those that run a command; none for a profile
     * whose agents may change files.
     *
     * @param  bool  $isContained
     * @return list<ToolRuleData>
     */
    private function readingRules(bool $isContained): array
    {
        if (! $this->onlyReads) {
            return [];
        }

        $refusal = self::readingRefusal();
        $changing = ToolConditionData::ofTypes(ToolType::Shell, ToolType::Write);
        $rules = [ToolRuleData::onlyReads($changing, $refusal, $isContained)];

        $starters = self::toolIndex()->namesWith(RunsShellCommand::class);

        if ($starters !== []) {
            $rules[] = ToolRuleData::onlyReads(ToolConditionData::ofJournalTools($starters), $refusal);
        }

        return $rules;
    }

    /**
     * The rule that keeps the shell to committing; none for a profile that runs any command.
     *
     * @return list<ToolRuleData>
     */
    private function committingRules(): array
    {
        if (! $this->onlyCommits) {
            return [];
        }

        return [ToolRuleData::allowedCommands(['git add', 'git commit'], __('profiles.prompts.only_commits'))];
    }

    /**
     * The rules for the tools of the journal the profile does not name, and for those that run a command while it has
     * no shell. The tools that start a child agent have rules of their own.
     *
     * @param  list<string>  $starters
     * @return list<ToolRuleData>
     */
    private function journalToolRules(array $starters): array
    {
        $free = [...self::toolIndex()->namesWith(AlwaysAvailable::class), ...$starters];
        $rules = [];

        if ($this->journalTools !== []) {
            $outsideList = ToolConditionData::everyJournalTool()
                ->exceptJournalTools([...$this->journalTools, ...$free]);

            $rules[] = ToolRuleData::deny($outsideList, $this->outsideListRefusal(ToolRuleData::TOOL_NAME));
        }

        foreach ($this->refusalOfTool(ToolType::Shell) as $reason) {
            $running = array_diff(self::toolIndex()->namesWith(RunsShellCommand::class), $free);

            array_push($rules, ...ToolRuleData::denyJournalTools(array_values($running), $reason));
        }

        return $rules;
    }

    /**
     * A rule for each type of tool outside the journal the profile does not allow.
     *
     * @return list<ToolRuleData>
     */
    private function typeRules(): array
    {
        $rules = [];

        foreach (self::DRIVER_TYPES as $type) {
            foreach ($this->refusalOfTool($type) as $reason) {
                $rules[] = ToolRuleData::deny(ToolConditionData::ofTypes($type), $reason);
            }
        }

        return $rules;
    }

    /**
     * The rule that keeps changes inside the folders of the profile; none when it names no folders.
     *
     * @return list<ToolRuleData>
     */
    private function folderRules(): array
    {
        if ($this->folders === []) {
            return [];
        }

        $outside = ToolConditionData::ofTypes(...self::DRIVER_TYPES)->changingOutside($this->folders);

        return [ToolRuleData::deny($outside, $this->fileRefusal())];
    }

    /**
     * Why a change outside the folders of the profile is refused, with a place for the name of the file.
     */
    private function fileRefusal(): string
    {
        return __('profiles.prompts.files_refused', [
            'folders' => Arr::join($this->folders, ', ', ' and '),
            'file' => ToolRuleData::FILE,
        ]);
    }

    /**
     * Whether its agents may change files: they do more than read, and every tool is allowed, or the writing tools or the
     * shell are.
     */
    public function writesFiles(): bool
    {
        if ($this->onlyReads) {
            return false;
        }

        if ($this->tools === []) {
            return true;
        }

        return array_any($this->tools, self::isWritingTool(...));
    }

    /**
     * Why starting a child agent is refused: a journal one needs its switch and the dispatch tool, a native one also
     * its own switch and the child agent tools; none when the profile allows it.
     *
     * @param  bool  $isNative
     * @return Option<string>
     */
    public function dispatchRefusal(bool $isNative): Option
    {
        if (! $this->canStartAgents) {
            return new Some(__('profiles.prompts.dispatch_off'));
        }

        $journal = $this->refusalOfMarkedTool(StartsAgent::class);

        if ($journal->isDefined() || ! $isNative) {
            return $journal;
        }

        if (! $this->canStartNativeAgents) {
            return new Some(__('profiles.prompts.native_dispatch_off'));
        }

        return $this->refusalOfTool(ToolType::Agent);
    }

    /**
     * Why the journal tool is refused; none when the profile allows it.
     *
     * @param  string  $name
     * @return Option<string>
     */
    public function refusalOfJournalTool(string $name): Option
    {
        $tools = self::toolIndex();

        if (in_array($name, $tools->namesWith(AlwaysAvailable::class), true)) {
            return None::create();
        }

        if ($this->isOutsideList($name)) {
            return new Some($this->outsideListRefusal($name));
        }

        if (in_array($name, $tools->namesWith(RunsShellCommand::class), true)) {
            return $this->refusalOfTool(ToolType::Shell);
        }

        return None::create();
    }

    /**
     * Why a registered tool with the attribute is refused, if any is refused.
     *
     * @param  class-string  $attribute
     * @return Option<string>
     */
    private function refusalOfMarkedTool(string $attribute): Option
    {
        foreach (self::toolIndex()->namesWith($attribute) as $name) {
            $refusal = $this->refusalOfJournalTool($name);

            if ($refusal->isDefined()) {
                return $refusal;
            }
        }

        return new None();
    }

    /**
     * The registered journal tools and their declared attributes.
     */
    private static function toolIndex(): ToolIndex
    {
        return Container::getInstance()->make(ToolIndex::class);
    }

    /**
     * Whether the profile names its tools of the journal and this is none of them.
     */
    private function isOutsideList(string $name): bool
    {
        return $this->journalTools !== [] && ! in_array($name, $this->journalTools, true);
    }

    /**
     * Why a tool of the journal the profile does not name is refused.
     */
    private function outsideListRefusal(string $name): string
    {
        return __('profiles.prompts.journal_tool_refused', [
            'name' => $name,
            'allowed' => implode(', ', $this->journalTools),
        ]);
    }

    /**
     * Why a tool of the type is refused; none when the profile allows it.
     *
     * @param  ToolType  $type
     * @return Option<string>
     */
    public function refusalOfTool(ToolType $type): Option
    {
        if ($this->isAllowed($type)) {
            return None::create();
        }

        $labels = array_map(static fn (ToolType $allowed): string => $allowed->label(), $this->tools);
        $allowed = Arr::join($labels, ', ', ' and ');

        return new Some(__('profiles.prompts.tool_refused', [
            'label' => $type->label(),
            'allowed' => $allowed,
        ]));
    }

    /**
     * Whether the profile may use tools of this type; one that names none may use all.
     */
    private function isAllowed(ToolType $type): bool
    {
        return $this->tools === [] || in_array($type, $this->tools, true);
    }

    /**
     * Whether the tool changes files.
     */
    private static function isWritingTool(ToolType $tool): bool
    {
        return $tool->isOneOf(ToolType::Write, ToolType::Shell);
    }
}
