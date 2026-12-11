<?php

declare(strict_types=1);

namespace App\Http\Enums;

/**
 * The host's icons a page or a navigation item may name; each value is a shape the browser's Icon component draws.
 */
enum Icon: string
{
    case Home = 'home';
    case Speech = 'speech';
    case Plan = 'plan';
    case Tasks = 'todos';
    case Rules = 'rules';
    case Documents = 'document';
    case Report = 'report';
    case Command = 'command';
    case Page = 'page';
    case SidebarCollapse = 'sidebar-collapse';
    case SidebarExpand = 'sidebar-expand';
    case SignOut = 'sign-out';
    case Keyboard = 'keyboard';
    case Activity = 'activity';
    case Stop = 'stop';
    case Question = 'question';
    case Accounts = 'accounts';
    case Connections = 'connections';
    case Sequence = 'sequence';
    case Reminder = 'clock';
    case Settings = 'settings';
    case Agents = 'agents';
    case Profiles = 'profiles';
    case Skills = 'skill';
    case Project = 'folder';
    case Github = 'github';
    case Laptop = 'laptop';
    case File = 'file';
    case Terminal = 'term';
    case Restart = 'refresh';
    case Start = 'start';
    case Continue = 'arrow';
    case Back = 'back';
    case Add = 'plus';
    case Done = 'tick';
    case Memory = 'memory';
    case Model = 'chip';
    case Effort = 'bolt';
    case Compacted = 'minimize';
    case Records = 'records';
}
