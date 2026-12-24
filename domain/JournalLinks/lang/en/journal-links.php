<?php

declare(strict_types=1);

return [
    // ----------[ Address ]----------

    'address.no_secret' => 'Secret not found',
    'address.off' => 'Off',

    // ----------[ Domain ]----------

    'domain.description' => 'Share a chat with someone in another journal.',
    'domain.title' => 'Other journals',

    // ----------[ Ending ]----------

    'ending.again' => 'Invite again',
    'ending.here' => 'You left',
    'ending.quiet' => 'Away for 30 days',
    'ending.there' => ':name left',

    // ----------[ Frontend ]----------

    'frontend.address.again' => 'Try again',
    'frontend.address.changes' => 'New address at each start',
    'frontend.address.key' => 'Key',
    'frontend.address.key_refused' => 'Refused by :service',
    'frontend.address.key_saved' => 'Saved',
    'frontend.address.reached' => 'Reached at',
    'frontend.address.server' => 'Server',
    'frontend.address.server_hint' => 'Runs :service',
    'frontend.address.since' => 'since :time',
    'frontend.address.states.key_needed' => 'Key needed',
    'frontend.address.states.not_public' => 'Not public',
    'frontend.address.states.open' => 'Open',
    'frontend.address.states.public' => 'Public',
    'frontend.address.states.refused' => 'Closed',
    'frontend.address.states.server_needed' => 'Server needed',
    'frontend.address.states.starting' => 'Starting',
    'frontend.address.states.stopped' => 'Stopped',
    'frontend.address.title' => 'Address',
    'frontend.address.tunnel' => 'Tunnel',
    'frontend.address.tunnel_changed' => 'Changed',
    'frontend.address.tunnel_hint' => 'Opens only invites and shared chats',
    'frontend.invite.breaks' => 'Breaks when the tunnel restarts',
    'frontend.invite.copy' => 'Copy link',
    'frontend.invite.done' => 'Done',
    'frontend.invite.kind' => 'Invite',
    'frontend.invite.label' => 'Name of the chat',
    'frontend.invite.link' => 'Link',
    'frontend.invite.open' => 'Open invites',
    'frontend.invite.rules' => 'Shown once · Works once',
    'frontend.invite.send' => 'Invite',
    'frontend.invite.tunnel' => 'Set up a tunnel',
    'frontend.invite.unreachable' => 'Needs a public address',
    'frontend.invite.withdraw' => 'Withdraw',
    'frontend.join.chat' => 'Chat',
    'frontend.join.journal' => 'Journal',
    'frontend.join.paste' => 'Paste link',
    'frontend.join.send' => 'Join',
    'frontend.join.title' => 'Join a journal',
    'frontend.until.later' => 'Until :time',
    'frontend.until.today' => 'Until today :time',
    'frontend.until.tomorrow' => 'Until tomorrow :time',

    // ----------[ Invite ]----------

    'invite.created' => 'Invite made',
    'invite.title' => 'Invite a journal',
    'invite.withdrawn' => 'Invite withdrawn',

    // ----------[ Invite Filter ]----------

    'invite_filter.all' => 'All',
    'invite_filter.open' => 'Open',

    // ----------[ Invite Page ]----------

    'invite_page.text' => 'Open your own journal · New chat · Join another journal · Paste this link',
    'invite_page.title' => 'Invite to a chat',

    // ----------[ Invite Refused ]----------

    'invite_refused.expired' => 'Expired',
    'invite_refused.no_address' => 'Needs a public address',
    'invite_refused.too_many' => 'You have :limit open invites. Withdraw one first.',
    'invite_refused.used' => 'Already used',
    'invite_refused.withdrawn' => 'Withdrawn',

    // ----------[ Held ]----------

    'held.answer' => 'Answer',

    // ----------[ Leave ]----------

    'leave.confirm' => 'Leave this chat?',
    'leave.label' => 'Leave',
    'leave.line' => 'Ends it for both. Each keeps a copy.',

    // ----------[ Join Refused ]----------

    'join_refused.expired' => 'Expired',
    'join_refused.newer_version' => 'Needs a newer version',
    'join_refused.no_invite' => 'Not an invite link',
    'join_refused.nobody' => 'This agent works for nobody.',
    'join_refused.not_accepted' => 'Not accepted',
    'join_refused.not_found' => 'Not found',
    'join_refused.not_public' => 'Not a public address',
    'join_refused.not_reached' => 'Not reached. Try again.',
    'join_refused.used' => 'Already used',
    'join_refused.withdrawn' => 'Withdrawn',

    // ----------[ Journal Name ]----------

    'journal_name.owned' => 'Journal of :name',

    // ----------[ Link ]----------

    'link.joined' => 'Joined :journal',
    'link.left' => 'Left',

    // ----------[ Link Refused ]----------

    'link_refused.ended' => 'Ended',
    'link_refused.too_many' => 'This journal has :limit shared chats, the most there can be.',

    // ----------[ Mcp ]----------

    'mcp.create.description' => 'Makes an invite for someone in another journal. Its link opens one new chat, works once and is given only now: pass it on at once.',
    'mcp.create.done' => 'Invited another journal',
    'mcp.create.label' => 'The name of the chat it opens.',
    'mcp.index.description' => 'Lists the invites you made for other journals: those that still work, or all. It never shows a link again.',
    'mcp.index.done' => 'Listed the invites',
    'mcp.join.description' => 'Joins another journal with the link of an invite your user or its maker gave you. It opens one chat with whoever made it, with you and your user in it.',
    'mcp.join.done' => 'Joined another journal',
    'mcp.join.link' => 'The link of the invite.',
    'mcp.leave.description' => 'Leaves a chat shared with another journal, which ends it for both. Each side keeps a copy. Only when your user asks for it.',
    'mcp.leave.done' => 'Left a shared chat',
    'mcp.leave.inbox' => 'The id of the inbox of the chat.',
    'mcp.leave.none' => 'No chat of your user with another journal goes by this inbox.',
    'mcp.withdraw.description' => 'Withdraws an invite nobody used yet, so its link opens nothing.',
    'mcp.withdraw.done' => 'Withdrew an invite',
    'mcp.withdraw.invite' => 'The id of the invite.',

    // ----------[ Messages ]----------

    'messages.file' => 'File: :name',

    // ----------[ Settings ]----------

    'settings.invite_hours.description' => 'How long an invite for another journal works, 168 hours at most.',
    'settings.invite_hours.label' => 'An invite works',
    'settings.invite_hours.unit' => 'hours',
    'settings.name.description' => 'Shown to other journals',
    'settings.name.label' => 'Name of this journal',

    // ----------[ Tunnel ]----------

    'tunnel.key_hints.ngrok' => 'Authtoken',
    'tunnel.key_hints.tunler' => 'Secret of your account',
    'tunnel.providers.ngrok' => 'ngrok',
    'tunnel.providers.tunler' => 'Tunler',

    // ----------[ Unnamed ]----------

    'unnamed' => 'Unnamed',

    // ----------[ Work ]----------

    'work.is_work_allowed' => 'May work',
    'work.only_talk' => 'Only talk',
    'work.uses' => 'Uses :names',
    'work.uses_nothing' => 'No integrations',
];
