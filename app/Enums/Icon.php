<?php

declare(strict_types=1);

namespace App\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * The host's icons a page or a navigation item may name; each value is a shape the browser's Icon component draws.
 */
enum Icon: string
{
    use ComparesSelf;
    case Home = 'home';
    case Search = 'search';
    case Speech = 'speech';
    case Float = 'float';
    case Reply = 'reply';
    case Copy = 'copy';
    case React = 'smile';
    case Flag = 'flag';
    case Todos = 'todos';
    case Filter = 'filter';
    case Lines = 'lines';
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
    case Help = 'help';
    case Accounts = 'accounts';
    case Connections = 'connections';
    case Sequence = 'sequence';
    case Clock = 'clock';
    case Settings = 'settings';
    case Agents = 'agents';
    case User = 'user';
    case Unassigned = 'unassigned';
    case IdCard = 'id-card';
    case Book = 'book';
    case Books = 'books';
    case Project = 'folder';
    case Github = 'github';
    case Gitlab = 'gitlab';
    case Sentry = 'sentry';
    case Tunler = 'tunler';
    case Ngrok = 'ngrok';
    case Laptop = 'laptop';
    case File = 'file';
    case Terminal = 'term';
    case Toolbox = 'toolbox';
    case Layers = 'layers';
    case Code = 'code';
    case Restart = 'refresh';
    case Dashboard = 'dashboard';
    case Start = 'start';
    case Continue = 'arrow';
    case Back = 'back';
    case Add = 'plus';
    case Done = 'tick';
    case Bulb = 'bulb';
    case Model = 'chip';
    case Effort = 'bolt';
    case Compacted = 'minimize';
    case Records = 'records';
    case Bell = 'bell';
    case Journal = 'journal';
    case Sun = 'sun';
    case Moon = 'moon';
    case Appearance = 'appearance';
    case Monitor = 'monitor';
    case Wide = 'wide';
    case Branch = 'branch';
    case Lock = 'lock';
    case OpenOutside = 'pop-out';
    case Pin = 'pin';
    case Favorite = 'star';
    case Users = 'users';
    case Close = 'close';
    case Fold = 'chevron';
    case Unfold = 'chevron-down';
    case Tab = 'tab';
    case Plug = 'plug';
    case Power = 'power';
    case Link = 'link';
    case Invite = 'userplus';
    case Note = 'note';
    case Tag = 'tag';
    case Edit = 'pencil';
    case Delete = 'trash';
    case Flask = 'flask';
    case Hammer = 'hammer';
    case Server = 'server';
    case Eye = 'eye';
}
