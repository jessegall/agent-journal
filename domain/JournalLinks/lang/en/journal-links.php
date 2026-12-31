<?php

declare(strict_types=1);

return [
    // ----------[ Domain ]----------

    'domain.description' => 'Chats with other journals',
    'domain.title' => 'Shared chats',

    // ----------[ Ending ]----------

    'ending.again' => 'New invite',
    'ending.here' => 'You left',
    'ending.moved' => 'The address changed',
    'ending.quiet' => 'Inactive for 30 days',
    'ending.there' => ':name left',

    // ----------[ Frontend ]----------

    'frontend.invite.breaks' => 'Stops working when the tunnel restarts',
    'frontend.invite.copy' => 'Copy link',
    'frontend.invite.done' => 'Done',
    'frontend.invite.label' => 'Chat name',
    'frontend.invite.link' => 'Link',
    'frontend.invite.open' => 'Open invites',
    'frontend.invite.rules' => 'Shown once · Single use',
    'frontend.invite.send' => 'Invite',
    'frontend.invite.tunnel' => 'Set up a tunnel',
    'frontend.invite.type' => 'Invite',
    'frontend.invite.unreachable' => 'Needs a public address',
    'frontend.invite.withdraw' => 'Withdraw',
    'frontend.join.chat' => 'Chat',
    'frontend.join.journal' => 'Journal',
    'frontend.join.paste' => 'Paste link',
    'frontend.join.send' => 'Join',
    'frontend.join.title' => 'Join a shared chat',
    'frontend.shared.ask' => 'Ask an owner',
    'frontend.shared.ends' => 'Ends :date',
    'frontend.shared.none' => 'No shared chats',
    'frontend.shared.no_invites' => 'No new invites',
    'frontend.shared.title' => 'Shared',
    'frontend.shared.tunnels' => 'Tunnels',
    'frontend.service.kept' => 'Saved',
    'frontend.service.kept_until' => 'Saved until about :date',
    'frontend.service.off' => 'Off',
    'frontend.service.on' => 'On',
    'frontend.service.role' => 'Tunnel',
    'frontend.service.server' => 'Server',
    'frontend.service.sign_in' => 'Sign-in',
    'frontend.service.sign_in_again' => 'Sign in again',
    'frontend.service.signed_in' => 'Signed in',
    'frontend.service.state' => 'Status',
    'frontend.service.used_by' => 'Used by',
    'frontend.service.username' => 'User name',
    'frontend.machine.answer' => 'Answer',
    'frontend.machine.found' => 'Found on your machine',
    'frontend.machine.run' => 'Run this in a terminal on your machine',
    'frontend.machine.waiting' => 'Waiting for your machine · :count min',
    'frontend.tunnels.back' => 'Back to chat',
    'frontend.tunnels.back.ready' => 'The address is ready',
    'frontend.tunnels.back.title' => 'Invite someone',
    'frontend.tunnels.back.waits' => 'Needs a public address',
    'frontend.tunnels.ends' => 'Ends :date',
    'frontend.tunnels.in_use' => 'In use',
    'frontend.tunnels.no_address' => 'No public address',
    'frontend.tunnels.none_on' => 'No service is on',
    'frontend.tunnels.question.now' => 'Current',
    'frontend.tunnels.question.stays' => 'Not affected',
    'frontend.tunnels.question.then' => 'New',
    'frontend.tunnels.service' => 'Service',
    'frontend.tunnels.sign_in' => 'Sign in',
    'frontend.tunnels.since' => 'Since :time',
    'frontend.tunnels.uses' => 'Uses this address',
    'frontend.until.later' => 'Until :time',
    'frontend.until.today' => 'Until today :time',
    'frontend.until.tomorrow' => 'Until tomorrow :time',

    // ----------[ Invite ]----------

    'invite.title' => 'Invite someone',
    'invite.withdrawn' => 'Invite withdrawn',

    // ----------[ Invite Filter ]----------

    'invite_filter.all' => 'All',
    'invite_filter.open' => 'Open',

    // ----------[ Invite Page ]----------

    'invite_page.text' => 'Open your own journal, choose Join a shared chat and paste this link',
    'invite_page.title' => 'Invite to a chat',

    // ----------[ Invite Refused ]----------

    'invite_refused.expired' => 'Expired',
    'invite_refused.no_address' => 'Needs a public address',
    'invite_refused.too_many' => 'You have :limit open invites. Withdraw one first.',
    'invite_refused.used' => 'Already used',
    'invite_refused.withdrawn' => 'Withdrawn',

    // ----------[ Held ]----------

    'held.answer' => 'Let agents answer',

    // ----------[ Leave ]----------

    'leave.confirm' => 'Leave this chat?',
    'leave.label' => 'Leave',
    'leave.line' => 'Ends it for both. Each keeps a copy.',

    // ----------[ Join Refused ]----------

    'join_refused.expired' => 'Expired',
    'join_refused.newer_version' => 'Needs a newer version',
    'join_refused.no_invite' => 'Not an invite link',
    'join_refused.nobody' => 'This agent has no user, so it can\'t join.',
    'join_refused.not_accepted' => 'Not accepted',
    'join_refused.not_found' => 'Not found',
    'join_refused.not_public' => 'Not a public address',
    'join_refused.not_reached' => 'Couldn\'t connect. Try again.',
    'join_refused.used' => 'Already used',
    'join_refused.withdrawn' => 'Withdrawn',

    // ----------[ Journal Name ]----------

    'journal_name.owned' => ':name\'s journal',

    // ----------[ Link ]----------

    'link.joined' => 'Joined :journal',
    'link.left' => 'Left',

    // ----------[ Link Refused ]----------

    'link_refused.ended' => 'Closed',
    'link_refused.too_many' => 'This journal already has the maximum of :limit shared chats.',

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

    // ----------[ Machine ]----------

    'machine.cancel' => 'Cancel',
    'machine.from' => 'From your machine',
    'machine.key' => ':service key',
    'machine.shared' => 'Shared with your machine',
    'machine.use' => 'Use',

    // ----------[ Ngrok ]----------

    'ngrok.authtoken' => 'Authtoken',
    'ngrok.authtoken_note' => 'From your ngrok account',
    'ngrok.caution' => 'Another device can use this address',
    'ngrok.line' => 'One address on a free account',
    'ngrok.nothing_found' => 'No ngrok key found. Run ngrok config add-authtoken first.',
    'ngrok.name' => 'ngrok',

    // ----------[ Settings ]----------

    'settings.invite_hours.description' => '168 hours at most',
    'settings.invite_hours.label' => 'Invites expire after',
    'settings.invite_hours.unit' => 'hours',
    'settings.machine_tunnel.label' => 'Public address for connected machines',
    'settings.machine_tunnel.description' => 'Let your machines reach this journal through its tunnel.',

    // ----------[ Shared ]----------

    'shared.again' => 'Invite again',
    'shared.by_them' => 'Invited by them',
    'shared.by_you' => 'Invited by you',
    'shared.states.connected' => 'Connected',
    'shared.states.ended' => 'Closed',
    'shared.states.offline' => 'Offline',

    // ----------[ Tunler ]----------

    'tunler.create_account' => 'Create account',
    'tunler.fields.master_password' => 'Password of the server',
    'tunler.fields.password' => 'Password',
    'tunler.fields.secret' => 'Secret',
    'tunler.fields.server' => 'Server',
    'tunler.fields.username' => 'User name',
    'tunler.line' => 'Needs a Tunler server',
    'tunler.name' => 'Tunler',
    'tunler.new_account' => 'New account',
    'tunler.nothing_found' => 'No Tunler sign-in found. Run tunler login first.',
    'tunler.notes.master_password' => 'From whoever runs the server',
    'tunler.notes.password' => 'Your own choice · At least 8 characters',
    'tunler.notes.secret' => 'From tunler login on your machine',
    'tunler.notes.server' => 'From whoever runs it',
    'tunler.notes.username' => 'Your own choice',
    'tunler.refused.characters' => 'Letters, digits and . _ @ + -',
    'tunler.refused.no_server' => 'No Tunler server',
    'tunler.refused.not_allowed' => 'Not allowed here',
    'tunler.refused.not_reached' => 'Couldn\'t connect',
    'tunler.refused.taken' => 'Name taken',
    'tunler.refused.taken_or_wrong' => 'Taken, or wrong password',
    'tunler.refused.too_short' => 'At least 8 characters',
    'tunler.refused.try_later' => 'Try again in :count min',
    'tunler.refused.wrong' => 'Wrong secret',

    // ----------[ Service ]----------

    'service.ends_here' => 'Signs out here only',
    'service.ends_there' => 'Also signs out at :service',
    'service.role' => 'Tunnel',
    'service.sign_out' => 'Sign out',
    'service.states.failed' => 'Couldn\'t start',
    'service.states.in-use' => 'In use',
    'service.states.needs-user' => 'Needs you',
    'service.states.off' => 'Off',
    'service.states.signed-in' => 'Signed in, not in use',
    'service.states.signed-out' => 'Not signed in',
    'service.states.starting' => 'Starting…',
    'service.states.turned-off' => 'Turned off',
    'service.turn_off' => 'Turn off',
    'service.turn_on' => 'Turn on',

    // ----------[ Tunnel ]----------

    'tunnel.refused' => 'Sign-in refused by :service',
    'tunnel.signed_in' => 'Signed in',
    'tunnel.unknown' => 'There is no tunnel :name.',

    // ----------[ Tunnels ]----------

    'tunnels.address_changes' => 'New address after every restart',
    'tunnels.changed' => 'Changed · Check again',
    'tunnels.ask_owner' => 'Ask a journal owner to set up a public address',
    'tunnels.faults.did-not-start' => 'Did not start',
    'tunnels.faults.ended' => 'Closed unexpectedly',
    'tunnels.faults.in-use' => 'In use elsewhere',
    'tunnels.faults.key-lost' => 'Key lost',
    'tunnels.faults.key-unavailable' => 'Couldn\'t get the key',
    'tunnels.faults.name-taken' => 'Name taken',
    'tunnels.faults.not-reached' => 'Couldn\'t connect · Retrying',
    'tunnels.faults.too-many' => 'Limit reached at :service',
    'tunnels.faults.too-old' => 'Update the journal',
    'tunnels.line' => 'Only invites and shared chats are public',
    'tunnels.no_service' => 'No service',
    'tunnels.off_service' => ':service is off · Integrations',
    'tunnels.opens' => 'Also opens :what',
    'tunnels.opened.chats' => ':count chat|:count chats',
    'tunnels.opened.invites' => ':count invite|:count invites',
    'tunnels.opened.machines' => 'machines',
    'tunnels.question.machines' => 'Connected machines',
    'tunnels.none_on' => 'No service is on',
    'tunnels.question.account' => 'Use the account :name?',
    'tunnels.question.and_go_on' => '{0} Continue|{1} End :count chat and continue|[2,*] End :count chats and continue',
    'tunnels.question.and_switch' => '{0} Switch|{1} End :count chat and switch|[2,*] End :count chats and switch',
    'tunnels.question.ends' => 'Ends for good',
    'tunnels.question.invite' => 'Open invite',
    'tunnels.question.kept' => 'Not affected: :names',
    'tunnels.question.service_off' => 'Turn off :service?',
    'tunnels.question.sign_out' => 'Sign out of :service?',
    'tunnels.question.stops' => 'Paused · Ends after 30 days',
    'tunnels.question.switch' => 'Switch to :service?',
    'tunnels.question.turn_off' => 'Turn off the tunnel?',
    'tunnels.question.warning' => 'Changing accounts ends :count shared chat|Changing accounts ends :count shared chats',
    'tunnels.states.failed' => 'Couldn\'t start',
    'tunnels.states.needs-user' => 'Needs you',
    'tunnels.states.off' => 'Off',
    'tunnels.states.on' => 'On',
    'tunnels.states.starting' => 'Starting',
    'tunnels.sign_in_again' => 'Sign in again',
    'tunnels.this_server' => 'This server',
    'tunnels.title' => 'Tunnels',
    'tunnels.told.title' => 'Tunnel closed',
    'tunnels.try_again' => 'Try again',
    'tunnels.turn_off' => 'Turn off',
    'tunnels.turn_on' => 'Turn on',
    'tunnels.turn_on_service' => 'Turn on :service',
    'tunnels.use' => 'Use',
    'tunnels.uses.hosted.name' => 'Shared chats you started',
    'tunnels.uses.hosted.stopped' => 'Stopped',
    'tunnels.uses.invites.name' => 'Open invites',
    'tunnels.uses.invites.stopped' => 'Links do not work',
    'tunnels.uses.joined.name' => 'Shared chats you joined',
    'tunnels.uses.joined.needs_none' => 'Needs no address',
    'tunnels.uses.new.line' => 'Invite someone to a chat',
    'tunnels.uses.new.name' => 'New invites',
    'tunnels.uses.new.stopped' => 'Unavailable',
    'tunnels.uses.links' => ':count artifact link · Ends for good|:count artifact links · End for good',
    'tunnels.uses.others' => ':count from another user|:count from other users',
    'tunnels.uses.waiting' => 'Waiting',
    'tunnels.uses.works' => 'Working',

    // ----------[ Unnamed ]----------

    'unnamed' => 'Unnamed',

    // ----------[ Work ]----------

    'work.is_work_allowed' => 'Can work',
    'work.only_talk' => 'Chat only',
    'work.uses' => 'Uses :names',
    'work.uses_nothing' => 'No integrations',
];
