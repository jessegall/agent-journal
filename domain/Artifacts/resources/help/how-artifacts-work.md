---
position: 510
---
# How artifacts work

An artifact is a design or a report an agent makes, opened in the journal itself. You find them under [Artifacts](page:artifacts.index).

## What a still screen is

A screen is shown as one still file. The journal reads what the agent wrote and writes a new file from a list of what may stay, so nothing in it runs and nothing is loaded from outside. Fields are shown and a button does nothing.

While a screen is made it says **Preparing…**. One that can’t be made says **Couldn’t show this screen**, with the reason.

## What the lock holds

The screen stands in a frame that may do nothing, on an address of its own. It cannot run scripts, read your journal or send anything on. In Firefox and Safari the writing of the file is what holds.

## Play

On the page a screen is a picture: nothing in it can be clicked. **Play**, above it and in its middle, opens the design over the whole window, as something you can use: its buttons lead to other screens and its scripts run. A design with nothing to click, fill in or run has no **Play**; its button above fills the window with the picture.

Play runs a program an agent wrote, so never enter a password there. It can change what you copied. Never open its links in a new tab, never Alt-click or drag one and never save the page: what you open that way is no longer held back.

It needs Chrome or Edge. It works when you open a journal on your own machine at `localhost`, or a journal at a domain of its own that has a second domain for Play (`JOURNAL_PLAY_DOMAIN`). It doesn’t work through a tunnel or at a name on your network. Where it can’t, the page says **Requires Chrome or Edge** or **Play unavailable at this address**, and the button above fills the window with the picture. To switch Play off, leave `JOURNAL_PLAY_PORT` empty in the journal’s settings file. By itself the playing screen cannot reach your journal or anything else. Its right-click menu, the middle click and clicks with a key held are off. Esc, **Close** or **Stop** brings you back. After playing, your browser’s Back button may need more than one press to leave the page.

## Versions

Every publish is a new version that never changes. Open an older one from History and choose **Restore this version** to make it the newest again. Nothing is lost: all versions stay in the history. When a newer version comes while you look at an older one, choose **Go to newest version**.

## Source

**Source** shows the files as text, and what a screen leaves out. **Download source** saves them in one text file.

## Who sees what

Only who may open an artifact sees what an agent's tools about it were given and answered; others read just what the tool did. What an agent writes to files or says in a chat stays visible to the members of that chat.

## Restoring a whole machine

The backups the journal makes hold no links. A snapshot of the whole machine does: restored, it opens links you ended
since. Keep it off the network until you have ended every link under **Share**.

## Design systems

A design system is a zip with a `README.md` with its rules, `tokens.json` with colours and sizes, one `bundle.css`, a
folder for each component with a `README.md` and a `preview.html`, and its fonts. Bring it in with **New design system**.
Scripts in it never run. The `README.md` is UTF-8 text of 48 KB and 600 lines at most, without hidden characters, and
`bundle.css` holds 1 MB at most, `tokens.json` 256 KB with 40 groups and 8 themes. Agents get only the values that look
like CSS.

Choose it for the journal under **Settings, Artifacts**, or for a project on its page. Agents then get its colours, sizes
and the list of its components. Its rules count once you press **Use these rules** on its page. A newer version waits for
both again.
