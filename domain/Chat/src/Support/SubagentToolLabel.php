<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\JournalTool;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;

/**
 * What a subagent does now, in one line: the tool it used last with the file or command it was given.
 */
final readonly class SubagentToolLabel
{
    /**
     * The line of the tool the hook call requests; a file goes by its name, and a tool without a detail by its own.
     */
    public static function of(DriverRunHookCallResource $request): string
    {
        $toolName = JournalTool::nameOf($request->toolName->get());
        $detail = $request->detail->getOrElse($toolName);

        return match ($request->toolType) {
            ToolType::Read => __('chat.pages.subagents.now.read', ['detail' => basename($detail)]),
            ToolType::Write => __('chat.pages.subagents.now.write', ['detail' => basename($detail)]),
            ToolType::Shell => __('chat.pages.subagents.now.shell', ['detail' => $detail]),
            ToolType::Subagent => __('chat.pages.subagents.now.subagent', ['detail' => $detail]),
            ToolType::Journal, ToolType::Other => __('chat.pages.subagents.now.other', ['detail' => $toolName]),
        };
    }
}
