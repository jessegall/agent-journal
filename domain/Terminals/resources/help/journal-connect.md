---
position: 1260
---
# Journal Connect

Open [Machines](page:settings.machines) and set **Allow connections from** to **My network** when the other machine is on the same network. Choose **Connect machine**, and run the command on the machine you want to use. It works once, expires after 5 minutes, and installs anything the machine is missing. Name the machine and confirm there. A Mac then asks for your password, so its browser opens `https://journal.local` without a warning. Agents working there can access the same files and run the same commands as the person who connected the machine.

## Start work

Choose a project with a repository available to the journal. Under **Machine** on New chat, select where the agent will work. The machine prepares a separate copy. In the project settings, set the setup command under **Setup commands**, and choose files that Git ignores to send along under **Extra files to send**. When the work comes back, the journal keeps its branch for you to review.

Claude works there on a Claude account of the journal, so add one under [Accounts](page:accounts.index) first. Codex uses the sign-in of the machine itself: run `codex login` there once. The chat tells you if nobody is signed in.

Agents can also start chats and subagents on your connected machines, for this project or another one you own, from any Git commit. They can also let the journal pick a machine with room.

## Move ongoing work

Choose **Move to…** in the chat menu. The journal saves the branch and uncommitted changes, then starts a new session for the same agent. If the old machine is offline, the menu asks before using the last saved copy. The agent keeps its chat and tasks.

## Keep the connection running

In the Journal Connect window, press **B** and confirm **Background** to keep it running without the window; type `journal` to open it again. **X** stops it, and the copies stay on that machine. A machine that was asleep can resume its work. If you stopped work while it was offline, it stops when it comes back online.

To connect from another network, use a journal with its own HTTPS address, or turn on **Public address for connected machines** under [Tunnels](page:settings.tunnels). That address is only for connected machines and agents. To view the journal's pages, use its usual address.
