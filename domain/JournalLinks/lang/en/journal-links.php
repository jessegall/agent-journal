<?php

declare(strict_types=1);

return [
    // ----------[ Domain ]----------

    'domain.description' => 'Chats with other journals',
    'domain.title' => 'Shared chats',

    // ----------[ Ending ]----------

    'ending.again' => 'New invite',
    'ending.here' => 'You left',
    'ending.moved' => 'Public address changed',
    'ending.quiet' => 'Closed after 30 days of inactivity',
    'ending.there' => ':name left',

    // ----------[ Guest ]----------

    'guest.joined.earlier' => 'Guest · Read-only · Reads earlier messages',
    'guest.joined.new' => 'Guest · Read-only',
    'guest.joined.title' => 'Guest joined :chat',
    'guest.end_access' => 'Revoke access',
    'guest.end_link' => 'Revoke link',
    'guest.moment.earlier' => 'joined · Sees earlier messages',
    'guest.moment.label' => 'Guest joined',
    'guest.moment.new' => 'joined · Sees messages from here',
    'guest.name' => 'Guest',
    'guest.role.read' => 'Read-only',
    'guest.unseen' => 'A guest joined. Send again.',
    'guest.unused' => 'Unused link',
    'guest.way.label' => 'Guest link',
    'guest.way.line' => 'No account needed',
    'guest.refused.address' => 'No public address',
    'guest.refused.closed' => 'Guest links aren’t available in this chat',
    'guest.refused.full' => 'Guest limit reached',

    // ----------[ Frontend ]----------

    'frontend.guest.access' => 'Access',
    'frontend.guest.after' => ':duration after joining',
    'frontend.guest.copied' => 'Copied',
    'frontend.guest.copy' => 'Copy link',
    'frontend.guest.create' => 'Create link',
    'frontend.guest.day' => '1 day',
    'frontend.guest.earlier' => 'Earlier messages',
    'frontend.guest.ends' => 'Expires',
    'frontend.guest.ends_after' => 'Expires after',
    'frontend.guest.first_reads' => 'First person to join reads the whole chat',
    'frontend.guest.hour' => '1 hour',
    'frontend.guest.https' => 'Open the journal over HTTPS to create a link',
    'frontend.guest.join_by' => 'Join by',
    'frontend.guest.joined_line' => ':state · :role · Until :time',
    'frontend.guest.messages' => 'Messages',
    'frontend.guest.messages_all' => 'All',
    'frontend.guest.messages_new' => 'New only',
    'frontend.guest.month' => '30 days',
    'frontend.guest.new_link' => 'New link',
    'frontend.guest.no_address' => 'No public address',
    'frontend.guest.of' => ':count of :places',
    'frontend.guest.offline' => 'Offline',
    'frontend.guest.once' => 'Shown once · Single use',
    'frontend.guest.online' => 'Online',
    'frontend.guest.read_only' => 'Read-only',
    'frontend.guest.read_only_line' => 'View messages',
    'frontend.guest.repeat' => ':agent may repeat what it knows',
    'frontend.guest.repeat_any' => 'The agent may repeat what it knows',
    'frontend.guest.replace' => 'Replace link',
    'frontend.guest.see' => 'Guests see names, new messages and :agent’s answers',
    'frontend.guest.see_any' => 'Guests see names, new messages and answers',
    'frontend.guest.set_up' => 'Set up tunnel',
    'frontend.guest.tunnel' => 'Your tunnel service can read this chat',
    'frontend.guest.unconfirmed' => 'Couldn’t confirm. Try again.',
    'frontend.guest.until' => 'Until :time',
    'frontend.guest.unused_line' => ':role · Join by :time',
    'frontend.guest.week' => '7 days',
    'frontend.invite.breaks' => 'Stops working when the tunnel restarts',
    'frontend.invite.copy' => 'Copy link',
    'frontend.invite.done' => 'Done',
    'frontend.invite.label' => 'Chat name',
    'frontend.invite.link' => 'Link',
    'frontend.invite.open' => 'Open invites',
    'frontend.invite.rules' => 'Shown once · Single use',
    'frontend.invite.send' => 'Create invite',
    'frontend.invite.tunnel' => 'Set up tunnel',
    'frontend.invite.type' => 'Invite',
    'frontend.invite.unreachable' => 'Requires a public address',
    'frontend.invite.withdraw' => 'Withdraw',
    'frontend.join.chat' => 'Chat',
    'frontend.join.journal' => 'Journal',
    'frontend.join.paste' => 'Paste link',
    'frontend.join.send' => 'Join',
    'frontend.join.title' => 'Join a shared chat',
    'frontend.shared.ask' => 'Ask an owner',
    'frontend.shared.ends' => 'Expires :date',
    'frontend.shared.none' => 'No shared chats yet',
    'frontend.shared.no_invites' => 'Invites unavailable',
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
    'frontend.service.username' => 'Username',
    'frontend.machine.answer' => 'Confirm the prompt',
    'frontend.machine.found' => 'Found on your machine',
    'frontend.machine.run' => 'Run this in a terminal on your machine',
    'frontend.machine.waiting' => 'Waiting for your machine · Expires in :count min',
    'frontend.tunnels.back' => 'Back to chat',
    'frontend.tunnels.back.ready' => 'Public address ready',
    'frontend.tunnels.back.title' => 'Invite someone',
    'frontend.tunnels.back.waits' => 'Requires a public address',
    'frontend.tunnels.ends' => 'Expires :date',
    'frontend.tunnels.in_use' => 'In use',
    'frontend.tunnels.no_address' => 'No public address',
    'frontend.tunnels.none_on' => 'No active service',
    'frontend.tunnels.question.now' => 'Current',
    'frontend.tunnels.question.stays' => 'Not affected',
    'frontend.tunnels.question.then' => 'New',
    'frontend.tunnels.service' => 'Service',
    'frontend.tunnels.sign_in' => 'Sign in',
    'frontend.tunnels.since' => 'Since :time',
    'frontend.tunnels.uses' => 'Used by',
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
    'invite_page.title' => 'Chat invite',

    // ----------[ Invite Refused ]----------

    'invite_refused.expired' => 'Expired',
    'invite_refused.no_address' => 'Requires a public address',
    'invite_refused.too_many' => 'You have :limit open invites. Withdraw one first.',
    'invite_refused.used' => 'Already used',
    'invite_refused.withdrawn' => 'Withdrawn',

    // ----------[ Held ]----------

    'held.answer' => 'Let agents answer',

    // ----------[ Leave ]----------

    'leave.confirm' => 'Leave this chat?',
    'leave.label' => 'Leave',
    'leave.line' => 'Ends the chat for both sides. Each keeps a copy.',

    // ----------[ Join Refused ]----------

    'join_refused.expired' => 'Invite expired. Ask for a new one.',
    'join_refused.newer_version' => 'Not compatible. Update both journals.',
    'join_refused.no_invite' => 'Not an invite link',
    'join_refused.nobody' => 'This agent has no user, so it can\'t join.',
    'join_refused.not_accepted' => 'Couldn’t join. Ask for a new invite.',
    'join_refused.not_found' => 'Invite not found. Check the link.',
    'join_refused.not_public' => 'Not a public address',
    'join_refused.not_reached' => 'Couldn\'t connect. Try again.',
    'join_refused.used' => 'Invite already used. Ask for a new one.',
    'join_refused.withdrawn' => 'Invite withdrawn. Ask for a new one.',

    // ----------[ Journal Name ]----------

    'journal_name.owned' => ':name\'s journal',

    // ----------[ Link ]----------

    'link.joined' => 'Joined :journal',
    'link.left' => 'Left shared chat',

    // ----------[ Link Refused ]----------

    'link_refused.ended' => 'This chat is closed.',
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
    'machine.key' => ':service token',
    'machine.shared' => 'Shared with your machine',
    'machine.use' => 'Use',

    // ----------[ Ngrok ]----------

    'ngrok.authtoken' => 'Authtoken',
    'ngrok.authtoken_note' => 'From your ngrok account',
    'ngrok.caution' => 'Another device can use this address',
    'ngrok.line' => 'Free plan: one address',
    'ngrok.nothing_found' => 'No ngrok authtoken found. Run ngrok config add-authtoken first.',
    'ngrok.name' => 'ngrok',

    // ----------[ Settings ]----------

    'settings.invite_hours.description' => 'Maximum 168 hours',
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
    'tunler.fields.master_password' => 'Server password',
    'tunler.fields.password' => 'Password',
    'tunler.fields.secret' => 'Secret',
    'tunler.fields.server' => 'Server',
    'tunler.fields.username' => 'Username',
    'tunler.line' => 'Needs a Tunler server',
    'tunler.name' => 'Tunler',
    'tunler.new_account' => 'New account',
    'tunler.nothing_found' => 'No Tunler sign-in found. Run tunler login first.',
    'tunler.notes.master_password' => 'From the server’s administrator',
    'tunler.notes.password' => 'At least 8 characters',
    'tunler.notes.secret' => 'From tunler login on your machine',
    'tunler.notes.server' => 'From the server’s administrator',
    'tunler.notes.username' => 'Choose a username',
    'tunler.refused.characters' => 'Letters, digits and . _ @ + -',
    'tunler.refused.no_server' => 'No Tunler server found at this URL',
    'tunler.refused.not_allowed' => 'Access denied by the server',
    'tunler.refused.not_reached' => 'Couldn\'t connect',
    'tunler.refused.taken' => 'Name already in use',
    'tunler.refused.taken_or_wrong' => 'Username in use, or incorrect password',
    'tunler.refused.too_short' => 'At least 8 characters',
    'tunler.refused.try_later' => 'Try again in :count min',
    'tunler.refused.wrong' => 'Incorrect secret',

    // ----------[ Reach ]----------

    'reach.again' => 'Checking again every minute',
    'reach.page-unreachable' => 'Shared pages unreachable',
    'reach.reached' => 'Reachable',
    'reach.unverified' => 'Not verified',
    'reach.viewer-unreachable' => 'Shared viewer unreachable',

    // ----------[ Service ]----------

    'service.ends_here' => 'Only signs out of this journal',
    'service.ends_there' => 'Also signs out of :service',
    'service.role' => 'Tunnel',
    'service.sign_out' => 'Sign out',
    'service.states.failed' => 'Couldn\'t start',
    'service.states.in-use' => 'In use',
    'service.states.needs-user' => 'Needs you',
    'service.states.off' => 'Off',
    'service.states.pages-unreachable' => 'Shared pages unreachable',
    'service.states.signed-in' => 'Signed in · Not in use',
    'service.states.signed-out' => 'Not signed in',
    'service.states.starting' => 'Starting…',
    'service.states.turned-off' => 'Paused',
    'service.states.viewer-unreachable' => 'Shared viewer unreachable',
    'service.turn_off' => 'Turn off',
    'service.turn_on' => 'Turn on',

    // ----------[ Tunnel ]----------

    'tunnel.refused' => 'Couldn’t sign in to :service',
    'tunnel.signed_in' => 'Signed in',
    'tunnel.unknown' => 'There is no tunnel :name.',

    // ----------[ Tunnels ]----------

    'tunnels.address_changes' => 'New address after every restart',
    'tunnels.changed' => 'The tunnel changed. Review it and try again.',
    'tunnels.ask_owner' => 'Ask a journal owner to set up a public address',
    'tunnels.faults.did-not-start' => 'Couldn’t start',
    'tunnels.faults.ended' => 'Closed unexpectedly',
    'tunnels.faults.in-use' => 'In use elsewhere',
    'tunnels.faults.key-lost' => 'Saved sign-in lost · Sign in again',
    'tunnels.faults.key-unavailable' => 'Couldn’t load the saved sign-in',
    'tunnels.faults.name-taken' => 'Name already in use',
    'tunnels.faults.not-reached' => 'Couldn’t connect · Trying again',
    'tunnels.faults.too-many' => 'Limit reached at :service',
    'tunnels.faults.too-old' => 'Journal update required',
    'tunnels.line' => 'Only invites and shared chats are public',
    'tunnels.no_service' => 'No service',
    'tunnels.off_service' => ':service is off · Turn on in Integrations',
    'tunnels.opens' => 'Also used by :what',
    'tunnels.opened.chats' => ':count chat|:count chats',
    'tunnels.opened.invites' => ':count invite|:count invites',
    'tunnels.opened.machines' => 'machines',
    'tunnels.question.machines' => 'Connected machines',
    'tunnels.none_on' => 'No active service',
    'tunnels.question.account' => 'Use the account :name?',
    'tunnels.question.and_go_on' => '{0} Continue|{1} End :count chat and continue|[2,*] End :count chats and continue',
    'tunnels.question.and_switch' => '{0} Switch|{1} End :count chat and switch|[2,*] End :count chats and switch',
    'tunnels.question.ends' => 'Revoked permanently',
    'tunnels.question.invite' => 'Open invite',
    'tunnels.question.kept' => 'Not affected: :names',
    'tunnels.question.service_off' => 'Turn off :service?',
    'tunnels.question.sign_out' => 'Sign out of :service?',
    'tunnels.question.stops' => 'Paused · Expires after 30 days',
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
    'tunnels.uses.hosted.stopped' => 'Paused',
    'tunnels.uses.invites.name' => 'Open invites',
    'tunnels.uses.invites.stopped' => 'Links stop working',
    'tunnels.uses.joined.name' => 'Shared chats you joined',
    'tunnels.uses.new.line' => 'Invite someone to a chat',
    'tunnels.uses.new.name' => 'New invites',
    'tunnels.uses.new.stopped' => 'Unavailable',
    'tunnels.uses.links' => ':count public link · Revoked permanently|:count public links · Revoked permanently',
    'tunnels.uses.others' => ':count from another user|:count from other users',
    'tunnels.uses.waiting' => 'Waiting',
    'tunnels.uses.works' => 'Active',

    // ----------[ Unnamed ]----------

    'unnamed' => 'Unnamed',

    // ----------[ Work ]----------

    'work.is_work_allowed' => 'Can work',
    'work.only_talk' => 'Chat only',
    'work.uses' => 'Uses :names',
    'work.uses_nothing' => 'No integrations',

    // ----------[ Overview ]----------

    'overview.outside_words' => 'Words from outside',
];
