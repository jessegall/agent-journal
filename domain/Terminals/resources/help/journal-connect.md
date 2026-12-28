---
position: 1260
---
# Journal Connect

Open [Machines](page:settings.machines) and set **Machines may ask from** to **My network** when the other machine is on the same network. Choose **Connect machine**, and run the line on the machine you want to use. It works once, for 5 minutes, and brings what the machine lacks. Give the machine a name and agree there. A Mac then asks for your password, so its browser opens `https://journal.local` without a warning. Agents working there have the file and command access of the person running the worker.

## Start work

Choose a project with a repository available to the journal. Under **Machine** on New chat, select where the agent will work. The machine prepares a separate copy. **Prepare** and **Also send** in the project settings specify the setup command and ignored files to send. The journal keeps the returned branch for review.

Claude works there on a Claude account of the journal, so add one under [Accounts](page:accounts.index) first. Codex uses the sign-in of the machine itself: run `codex login` there once. The chat says so when nobody is signed in.

An agent can use `machines_index` to look up names and available places. In `chats_create`, give `machine` and `project` to start a new chat there. In `agents_dispatch`, give `machine` to use the current project or add a `project` ID to use another project you own. Include `commit` to select a Git revision. Use `any` on `agents_dispatch` to choose an eligible machine with room.

## Move ongoing work

Choose **Move to…** in the chat menu. The journal saves the branch and loose work before it opens a fresh session for the same agent. If the old machine is offline, the menu asks before using the last saved snapshot. The chat and tasks stay with the agent.

## Keep the worker running

Press **B** in its window and confirm **Background**, then type `journal` to open the window again. **X** stops the worker and leaves its copies on that machine. A sleeping machine can resume its work, and a stop requested while it was offline takes effect when it returns.

For access from another network, connect through a journal with its own HTTPS address, or enable **Public address for connected machines** under [Tunnels](page:settings.tunnels). The tunnel accepts connection and agent requests. Open the journal's usual address for its web pages.
