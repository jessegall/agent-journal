# Addresses you may reach

In a cluster your container reaches the web alone, over HTTPS. Any other address and port is closed, such as SSH on a
server, unless a user opened it for your profile. `profiles_index` gives the `addresses` of each profile.

Does your work need one that is closed? Stop at the first yes.

1. Does another profile have it? Start a subagent on that profile with `agents_dispatch`.
2. Otherwise tell your user what to add: the address, the port and why. They add it in the journal under Profiles, the name
   of your profile, Access, May reach. It holds from your next turn on.

Only a user opens an address, so `profiles_create` and `profiles_update` refuse it from you. A private address stays closed
for everyone.
