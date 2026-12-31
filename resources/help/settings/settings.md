---
position: 1500
subject: Settings
icon: settings
---
# Settings

All settings for the whole journal are in one place, under the name of the journal at the top left.

## Find a setting

Open the [settings](page:settings) and type a word in the search. It looks through every section.

## Switch a part of the journal off

Each part, such as Automations, has its own section with a switch. When it is off, it disappears from the menu and agents can't use it. Its data is kept and comes back when you turn it on again.

## Open the journal on your other machines

Every machine on the same network opens the journal at `https://journal.local`. Everybody signs in there with their own email and password. You can turn this off with **Local network access** under [System](page:settings).

Your browser asks once whether you trust the page, because the journal created its own certificate. Another journal on the same network gets `https://journal-2.local`: the address is shown next to the switch. When you turn it off, the address stops working right away.

## Resources

Under [Resources](page:settings.resources) you set how many agents and processes can run at the same time, and how much memory they get.

## Troubleshooting

The [system log](page:settings.system-log) and [Health](page:settings.health) show what failed and what is slow. Only an owner sees them.
