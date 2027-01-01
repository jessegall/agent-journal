---
name: Profiles
description: "Read before you make or change a profile, or when your work needs an address on the web that is closed."
required: false
---

# Addresses you may reach

In a cluster your container reaches the web alone, over HTTPS. Any other address and port is closed, such as SSH on a
server, unless it is open for your profile. `profiles_index` gives of each profile the `addresses` that are open, the
`waitingAddressRequests`: how many requests await a decision, and `canOpenAddresses`: whether its agents open addresses themselves.

Does your work need an address that is closed? Stop at the first yes.

1. Does another profile have it? Start a subagent on that profile when yours lets you, or ask the agent or user you work
   for to have it done there.
2. Does your profile come with the journal, such as Coordinator? It cannot change. Make one with `profiles_create`, with
   the address and its port in `access.addresses` and why you need it in `reason`. It works for an agent on that
   profile once the address is open.
3. Otherwise add the address and its port to `access.addresses` of your profile with `profiles_update`, and why you need
   it in `reason`.

With the permission the address opens at once. Without it your user gets a card in the chat with Allow and Deny. Request
it once and go on with other work: the journal starts you again when they chose.

An open address holds from your next turn on, and for a new subagent at once. Only a user gives a profile the permission.
A private address stays closed for everyone.

# Profiles

A profile has a model and an effort for each driver, and one preferred `driver`. Its agents run on the preferred one
while an account of it has usage left, and otherwise on another of its choices. Set the others in `choices`.

You change the profiles that you, your subagents or your user made. By one of another agent you work, and you start
subagents on it, but you do not change it: ask that agent, or make one with `profiles_create`. An address you may always
request for the profile you work by.
