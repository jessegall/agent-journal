# Which language runs where

Each place the journal runs has one language. Write code only in the language of the place it runs.

- **PHP** runs only in our own server containers: the Laravel site and every container that runs one of our own
  services, such as app, queue, dispatcher, drivers, ticker, scheduler, share, credentials and reverb.
- **Shell** runs everywhere else:
  - in agent containers, beside the agent program. An agent image has no PHP installed;
  - on a user's machine: the installer, the terminal installations and the terminal bundle, the drivers on a host,
    a connected remote project and the menu library the terminals use.
- **TypeScript and Vue** run in the browser.
- **No Python** in version 6, anywhere. Version 5 runs version 6 and keeps its own Python. A scratch script of your
  own outside the project may be in any language.

When a job needs something the place's language does not have, such as a pseudo-terminal on a user's machine, use a
standard system program from shell (`script`, `jq`, `curl`). Never add another language to do it.

A shell script follows "Shell scripts": a JSON, PHP or Python piece is never pasted into it.
