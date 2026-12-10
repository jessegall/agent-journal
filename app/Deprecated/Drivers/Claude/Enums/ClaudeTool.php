<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Claude\Enums;

use App\Deprecated\Access\Data\ResourceRequest;
use App\Deprecated\Access\Dtos\AccessOperationDeclaration;
use App\Deprecated\Access\Enums\ResourceType;
use App\Deprecated\Shell\Enums\ShellAccess;
use App\Deprecated\Drivers\Exceptions\UnsupportedHook;
use App\Deprecated\Support\Files\Enums\FileOperation;
use App\Deprecated\Support\Inputs\Data\DriverToolInput;

/**
 * The Claude Code tools the adapter knows, and what each one is to the journal.
 *
 * @deprecated
 */
enum ClaudeTool: string
{
    case Bash = 'Bash';
    case Edit = 'Edit';
    case MultiEdit = 'MultiEdit';
    case Write = 'Write';
    case NotebookEdit = 'NotebookEdit';
    case Read = 'Read';
    case Glob = 'Glob';
    case Grep = 'Grep';
    case LS = 'LS';
    case WebFetch = 'WebFetch';
    case WebSearch = 'WebSearch';
    case TodoWrite = 'TodoWrite';
    case ToolSearch = 'ToolSearch';
    case ListMcpResources = 'ListMcpResourcesTool';
    case ReadMcpResource = 'ReadMcpResourceTool';
    case ReadMcpResourceFolder = 'ReadMcpResourceDirTool';
    case Skill = 'Skill';

    public const string SURFACE = 'claude';

    public const int DECLARATION_REVISION = 1;

    public static function named(string $toolName): self
    {
        return self::tryFrom($toolName) ?? throw UnsupportedHook::forTool('Claude Code', $toolName);
    }

    public function changesFiles(): bool
    {
        return match ($this) {
            self::Edit, self::MultiEdit, self::Write, self::NotebookEdit => true,
            self::Bash, self::Read, self::Glob, self::Grep, self::LS, self::WebFetch, self::WebSearch,
            self::TodoWrite, self::ToolSearch, self::ListMcpResources, self::ReadMcpResource,
            self::ReadMcpResourceFolder, self::Skill => false,
        };
    }

    /**
     * Whether the tool only keeps the driver's own task list, which reaches no file, network or journal resource.
     */
    public function hasSeparateTaskList(): bool
    {
        return $this === self::TodoWrite;
    }

    /**
     * Whether the tool loads one of the skills the journal handed the session, whole, from its read-only folder.
     */
    public function loadsSkill(): bool
    {
        return $this === self::Skill;
    }

    /**
     * Whether the tool reads, lists or searches files by the paths its input names.
     */
    public function isFileReader(): bool
    {
        return match ($this) {
            self::Read, self::Glob, self::Grep, self::LS => true,
            self::Bash, self::Edit, self::MultiEdit, self::Write, self::NotebookEdit, self::WebFetch, self::WebSearch,
            self::TodoWrite, self::ToolSearch, self::ListMcpResources, self::ReadMcpResource,
            self::ReadMcpResourceFolder, self::Skill => false,
        };
    }

    public function fileOperation(): FileOperation
    {
        return match ($this) {
            self::Write => FileOperation::Write,
            default => FileOperation::Edit,
        };
    }

    /**
     * Whether the tool finds or reads MCP tools and resources, which the start limits to the journal's server.
     */
    public function discoversJournalTools(): bool
    {
        return match ($this) {
            self::ToolSearch, self::ListMcpResources, self::ReadMcpResource, self::ReadMcpResourceFolder => true,
            self::Bash, self::Edit, self::MultiEdit, self::Write, self::NotebookEdit, self::Read,
            self::Glob, self::Grep, self::LS, self::WebFetch, self::WebSearch, self::TodoWrite, self::Skill => false,
        };
    }

    /**
     * Whether the tool names an MCP server or resource address the journal must check.
     */
    public function canReadResources(): bool
    {
        return match ($this) {
            self::ListMcpResources, self::ReadMcpResource, self::ReadMcpResourceFolder => true,
            self::Bash, self::Edit, self::MultiEdit, self::Write, self::NotebookEdit, self::Read,
            self::Glob, self::Grep, self::LS, self::WebFetch, self::WebSearch, self::TodoWrite,
            self::ToolSearch, self::Skill => false,
        };
    }

    /**
     * The operation a read, search or web call declares: what it needs where. A shell command and a file edit are
     * judged by their own inputs; the journal's discovery tools and the driver's own task list reach no resource.
     */
    public function operation(DriverToolInput $input): AccessOperationDeclaration
    {
        [$access, $type, $target] = match ($this) {
            self::Read => [
                [ShellAccess::Read],
                ResourceType::Path,
                $input->firstText('file_path'),
            ],
            self::Glob, self::Grep, self::LS => [
                [ShellAccess::Search],
                ResourceType::Path,
                $input->textArgument('path') ?? '.',
            ],
            self::WebFetch => [
                [
                    ShellAccess::Read,
                    ShellAccess::Network,
                ],
                ResourceType::Destination,
                $input->firstText('url'),
            ],
            self::WebSearch => [
                [
                    ShellAccess::Read,
                    ShellAccess::Network,
                ],
                ResourceType::Destination,
                'web search',
            ],
            self::Bash, self::Edit, self::MultiEdit, self::Write, self::NotebookEdit, self::TodoWrite, self::ToolSearch,
            self::ListMcpResources, self::ReadMcpResource, self::ReadMcpResourceFolder,
            self::Skill => $this->refuseOperation(),
        };

        $name = sprintf('claude:%s', $this->value);

        return new AccessOperationDeclaration(
            self::SURFACE,
            $name,
            $access,
            [ResourceRequest::from(['type' => $type, 'target' => $target])],
            [$target],
            self::DECLARATION_REVISION,
        );
    }

    /**
     * @throws UnsupportedHook
     */
    private function refuseOperation(): never
    {
        throw UnsupportedHook::notAnOperation('Claude Code', $this->value);
    }
}
