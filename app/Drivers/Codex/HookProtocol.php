<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers\HookPayload;
use App\Drivers\JsonHookProtocol;
use App\Engine\Drivers\Dto\WebPage;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\ScriptReply;
use App\Engine\Options\Option;
use App\Engine\States\Enums\HookType;
use Illuminate\Support\Str;
use Override;

/**
 * Codex's hooks: its shell tool reports what it printed as one text.
 */
final readonly class HookProtocol extends JsonHookProtocol
{
    /**
     * What Codex calls the id of the tool call in a request to a tool of the journal.
     */
    private const string TOOL_CALL_META = 'callId';

    /**
     * The tool Codex searches the web, its images and its papers with, and opens a page with.
     */
    private const string WEB_TOOL = 'webrun';

    /**
     * The lists of the web tool's input that hold what it searches for.
     */
    private const array SEARCHES = ['search_query', 'literature_search_query', 'image_query'];

    /**
     * The key of the words of one search.
     */
    private const string SEARCH_WORDS = 'q';

    /**
     * The list of the web tool's input that holds the pages it opens.
     */
    private const string OPENED_PAGES = 'open';

    /**
     * The key of one page: its address, or the mark an earlier search gave it.
     */
    private const string OPENED_PAGE = 'ref_id';

    /**
     * What stands between two pages in the answer of the web tool.
     */
    private const string PAGE_LINE = "\n--------------------------------------------------------------------------------\n";

    /**
     * The tools an agent writes with to one that Codex started for it, or that started it.
     */
    private const array MESSAGE_TOOLS = ['collaborationsend_message', 'collaborationfollowup_task'];

    /**
     * The key of who gets the message.
     */
    private const string RECIPIENT = 'target';

    /**
     * What Codex calls the agent that started the others.
     */
    private const string FIRST_AGENT = '/root';

    /**
     * Codex's tools by what they do: it edits files through apply_patch, reads them through the shell and opens web pages
     * with its search.
     */
    public const array TOOL_TYPES = [
        'apply_patch' => ToolType::Write,
        'view_image' => ToolType::Read,
        'Bash' => ToolType::Shell,
        'web_search' => ToolType::Web,
        self::WEB_TOOL => ToolType::Web,
        'spawn_agent' => ToolType::Agent,
        'collaborationspawn_agent' => ToolType::Agent,
    ];

    /**
     * The key of each tool's input that says in a few words what the call does.
     */
    protected const array TOOL_DETAILS = [
        'Bash' => 'command',
        'view_image' => 'path',
        'web_search' => 'query',
        'spawn_agent' => 'task_name',
        'collaborationspawn_agent' => 'task_name',
    ];

    /**
     * The files an apply_patch names in its patch, also when the shell runs it.
     *
     * @param  HookPayload  $hook
     * @return list<string>
     */
    #[Override]
    protected function targetPathsOf(HookPayload $hook): array
    {
        return CodexPatch::of($hook)->paths();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function outputOf(HookPayload $hook): Option
    {
        return $hook->responseText();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function endsFailedServerTools(): bool
    {
        return false;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function toolCallIdOf(array $meta): Option
    {
        return Option::fromValue($meta[self::TOOL_CALL_META] ?? null)->filter(is_string(...));
    }

    /**
     * What the web tool searched for and which addresses it opened, or the name of the agent a message went to: Codex
     * encrypts the words of that message.
     *
     * @param  HookPayload  $hook
     * @return Option<string>
     */
    #[Override]
    protected function detailOf(HookPayload $hook): Option
    {
        if (self::isWebCall($hook)) {
            return self::webDetailOf($hook);
        }

        if ($hook->toolName()->filter(self::isMessageTool(...))->isDefined()) {
            return self::recipientOf($hook);
        }

        return parent::detailOf($hook);
    }

    /**
     * The name of the agent the message goes to; none for the one that started the others, which has no name.
     *
     * @param  HookPayload  $hook
     * @return Option<string>
     */
    private static function recipientOf(HookPayload $hook): Option
    {
        return $hook->toolInputText(self::RECIPIENT)
            ->reject(self::FIRST_AGENT)
            ->map(Str::afterLast(?, '/'));
    }

    /**
     * The searches of the web tool and the addresses it opened, in one line; none for a call that does neither.
     *
     * @param  HookPayload  $hook
     * @return Option<string>
     */
    private static function webDetailOf(HookPayload $hook): Option
    {
        $words = [];

        foreach (self::SEARCHES as $searches) {
            array_push($words, ...$hook->toolInputTexts($searches, self::SEARCH_WORDS));
        }

        $opened = $hook->toolInputTexts(self::OPENED_PAGES, self::OPENED_PAGE);

        array_push($words, ...array_filter($opened, self::isWebAddress(...)));

        return Option::fromValue(implode(', ', $words));
    }

    /**
     * The pages the web tool answered with. Codex gives them as one text, each with its title and its address on its
     * first line; a page that was cut off there is left out.
     */
    #[Override]
    protected function webPagesOf(HookPayload $hook): array
    {
        if (! self::isWebCall($hook)) {
            return [];
        }

        $pages = [];

        foreach ($hook->responseText() as $answer) {
            foreach (explode(self::PAGE_LINE, $answer) as $page) {
                array_push($pages, ...self::webPageOf($page));
            }
        }

        return array_values(array_column($pages, null, 'url'));
    }

    /**
     * The page whose title and address in brackets stand on the first line of the text; none when no address does.
     *
     * @param  string  $page
     * @return Option<WebPage>
     */
    private static function webPageOf(string $page): Option
    {
        $line = Str::before($page, "\n");
        $title = Str::beforeLast($line, ' (');
        $url = Str::chopEnd(Str::afterLast($line, ' ('), ')');
        $isPage = str_ends_with($line, ')') && self::isWebAddress($url);

        return Option::when($isPage, new WebPage($title, $url));
    }

    /**
     * Whether the text is the address of a page, and not the mark an earlier search gave one.
     */
    private static function isWebAddress(string $text): bool
    {
        return Str::isUrl($text, ['http', 'https']);
    }

    /**
     * Whether the hook is about the web tool.
     */
    private static function isWebCall(HookPayload $hook): bool
    {
        return $hook->toolName()->select(self::WEB_TOOL)->isDefined();
    }

    /**
     * Whether an agent writes with the tool to another one of its session.
     */
    private static function isMessageTool(string $toolName): bool
    {
        return in_array($toolName, self::MESSAGE_TOOLS, true);
    }

    /**
     * Gives the answer to a hook call. Codex passes over a stop before a tool, so it gets a refusal of that tool
     * there.
     */
    #[Override]
    public function replyOf(HookCall $call, HookResponse $response): ScriptReply
    {
        if ($response->decision->is(HookDecision::Stop) && $call->isOf(HookType::ToolRequested)) {
            $refused = new HookResponse(HookDecision::Deny, $response->reason, isHeld: $response->isHeld);

            return parent::replyOf($call, $refused);
        }

        return parent::replyOf($call, $response);
    }
}
