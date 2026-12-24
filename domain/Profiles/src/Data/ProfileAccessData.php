<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalTool;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Mcp\Attributes\AlwaysAvailable;
use App\Mcp\Attributes\RunsShellCommand;
use App\Mcp\Attributes\StartsSubagent;
use App\Mcp\Contracts\ToolIndex;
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
     * @param  list<ToolType>  $tools  what the driver's own tools may do
     * @param  list<string>  $journalTools  names of the journal's tools, such as scripts_update
     * @param  list<string>  $folders  the folders whose files it may change, from the root of the project
     * @param  bool  $canDispatchSubagents  whether its agents may start a subagent of the journal
     * @param  bool  $canDispatchNativeSubagents  whether its agents may start a subagent of their own driver, which needs the journal's too
     * @param  array<string, list<string>>  $grants  what it may use of other parts of the journal, by the key of the grant
     * @param  list<ProfileAddressData>  $addresses  what it may reach besides the web
     * @param  bool  $canOpenAddresses  whether its agents may open addresses for profiles, which only a user turns on
     */
    public function __construct(
        public readonly array $tools = [],
        public readonly array $journalTools = [],
        #[PlainFolders]
        #[ProjectFolders]
        public readonly array $folders = [],
        #[AcceptedIf('canDispatchNativeSubagents', true)]
        public readonly bool $canDispatchSubagents = false,
        public readonly bool $canDispatchNativeSubagents = false,
        public readonly array $grants = [],
        #[DataCollectionOf(ProfileAddressData::class)]
        public readonly array $addresses = [],
        public readonly bool $canOpenAddresses = false,
    ) {}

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
     * Each address with its port, such as 203.0.113.7:22.
     *
     * @return list<string>
     */
    public function addressLabels(): array
    {
        return ProfileAddressData::labelsOf($this->addresses);
    }

    /**
     * What is chosen of the grant with the key; empty when the journal tool that uses it is refused.
     *
     * @param  string  $key
     * @param  string  $journalTool
     * @return list<string>
     */
    public function grantedValues(string $key, string $journalTool): array
    {
        if ($this->refusalOfJournalTool($journalTool)->isDefined()) {
            return [];
        }

        return $this->chosenOf($key);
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
     * The refusal of native subagents on a profile without journal subagents, in the profile's words.
     *
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return ['canDispatchSubagents.accepted_if' => __('profiles.refused.journal_required')];
    }

    /**
     * Whether an agent of the profile may use a project's own Docker: it may write anywhere in the project and run
     * commands, with nothing taken away.
     */
    public function allowsDocker(): bool
    {
        return $this->folders === []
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
     * Why the call is refused; none when the profile allows it.
     *
     * @param  HookCall  $call
     * @return Option<string>
     */
    public function refusalOf(HookCall $call): Option
    {
        if ($call->toolType->is(ToolType::Subagent)) {
            return $this->dispatchRefusal(true);
        }

        $journalToolName = self::journalToolNameOf($call);

        if ($journalToolName->filter(self::startsSubagent(...))->isDefined()) {
            return $this->dispatchRefusal(false);
        }

        return $journalToolName->flatMap($this->refusalOfJournalTool(...))
            ->orElse($this->refusalOfCall($call));
    }

    /**
     * The name of the journal tool the call is of; none for any other tool.
     *
     * @param  HookCall  $call
     * @return Option<string>
     */
    private static function journalToolNameOf(HookCall $call): Option
    {
        return $call->toolName->filter(JournalTool::isNamed(...))->map(JournalTool::nameOf(...));
    }

    /**
     * Whether the registered tool starts a subagent of the journal.
     */
    private static function startsSubagent(string $name): bool
    {
        $tools = self::toolIndex()->namesWith(StartsSubagent::class);

        return in_array($name, $tools, true);
    }

    /**
     * Whether its agents may change files: every tool is allowed, or the writing tools or the shell are.
     */
    public function writesFiles(): bool
    {
        if ($this->tools === []) {
            return true;
        }

        return array_any($this->tools, self::isWritingTool(...));
    }

    /**
     * Why starting a subagent is refused: a journal one needs its switch and the dispatch tool, a native one also its own
     * switch and the subagent tools; none when the profile allows it.
     *
     * @param  bool  $isNative
     * @return Option<string>
     */
    public function dispatchRefusal(bool $isNative): Option
    {
        if (! $this->canDispatchSubagents) {
            return new Some(__('profiles.prompts.dispatch_off'));
        }

        $journal = $this->refusalOfMarkedTool(StartsSubagent::class);

        if ($journal->isDefined() || ! $isNative) {
            return $journal;
        }

        if (! $this->canDispatchNativeSubagents) {
            return new Some(__('profiles.prompts.native_dispatch_off'));
        }

        return $this->refusalOfTool(ToolType::Subagent);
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
            $allowed = implode(', ', $this->journalTools);

            return new Some(__('profiles.prompts.journal_tool_refused', [
                'name' => $name,
                'allowed' => $allowed,
            ]));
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
     * The refusal of what the call does outside the journal, or of the files it changes; none for a tool of the journal.
     *
     * @param  HookCall  $call
     * @return Option<string>
     */
    private function refusalOfCall(HookCall $call): Option
    {
        if ($call->toolType->is(ToolType::Journal)) {
            return None::create();
        }

        return $this->refusalOfTool($call->toolType)->orElse($this->refusalOfFiles($call->targetFiles));
    }

    /**
     * Why a tool of the type is refused; none when the profile allows it.
     *
     * @param  ToolType  $type
     * @return Option<string>
     */
    private function refusalOfTool(ToolType $type): Option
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
     * Why changing the files is refused, naming the first one outside the folders; none when all lie inside.
     *
     * @param  list<string>  $files
     * @return Option<string>
     */
    private function refusalOfFiles(array $files): Option
    {
        if ($this->folders === []) {
            return None::create();
        }

        $folders = Arr::join($this->folders, ', ', ' and ');
        $outside = array_find($files, $this->isOutsideFolders(...));

        return Option::fromValue($outside)
            ->map(static fn (string $file): string => __('profiles.prompts.files_refused', [
                'folders' => $folders,
                'file' => $file,
            ]));
    }

    /**
     * Whether the file lies in none of the folders.
     */
    private function isOutsideFolders(string $file): bool
    {
        return ! array_any($this->folders, static fn (string $folder): bool => str_starts_with($file, "{$folder}/"));
    }

    /**
     * Whether the tool changes files.
     */
    private static function isWritingTool(ToolType $tool): bool
    {
        return $tool->isOneOf(ToolType::Write, ToolType::Shell);
    }
}
