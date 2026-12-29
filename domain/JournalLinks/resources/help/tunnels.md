---
position: 1250
---
# Tunnels

A journal on your own machine has no address on the internet. A tunnel gives it one for invites and shared chats. The owner can also enable requests from [connected machines](help:terminals/journal-connect). To view the journal's pages, keep using its usual address.

## Which service?

| Service | Good to know |
|---|---|
| ngrok | no server needed; a free account gets one address |
| Tunler | runs on your own server, or on that of someone you know |

Open [Tunnels](page:settings.tunnels), choose a service and sign in there. ngrok asks for an authtoken: copy it from your account on the ngrok website. For Tunler, enter the server address, and a user name and password that you choose.

## Already signed in on your machine?

Then the page says **Found on your machine**, with your name. Press **Use**, run the command it shows in a terminal there, and answer with `y`. Only then is your key sent to the journal, and you stay signed in on your machine too. The command works once and expires after 10 minutes.

On a phone, or if your journal runs in a cluster, you only see the sign-in form.

## When the address changes

Shared chats and invites keep using the address they were created with. Before you switch to another service or account, the page lists which chats will end and which will continue. You can still cancel.

## Turning it off

While the tunnel is off, nobody in another journal can reach your shared chats. Turn it on again and they continue. If it stays off for 30 days, they end.

## Not reachable?

The page shows why, for example a failed sign-in. If the tunnel loses its connection, it reconnects automatically.
