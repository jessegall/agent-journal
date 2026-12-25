---
position: 1130
---
# When it did not run

The page of an automation has its history: every run, what started it, and how it ended.

| Shown | What happened |
|---|---|
| Done | it did its work |
| Failed | something went wrong; open the run to read what |
| Skipped | it was not meant to run, for the reason beside it |
| Did not run | it was cancelled before it started |

## The computer was off

A time that passed while the journal was off is not lost. For one that repeats you choose what happens after: run only the last time that was missed, or all of them, with a pause in between.

> [!NOTE]
> How many it catches up on stands in the [settings of Automations](setting:automation.most_missed_times).

## Why it was skipped

- **Run limit:** it ran as often as you allowed it for this hour or day.
- **Would repeat itself:** its own work would start it again.
- **Too many automations in a row:** one started the other, and that one the next.

## Still not going?

Look at the top of its page. **Paused** means that somebody switched it off. **Needs you** means that it waits for an answer, or for a service that has to be connected.
