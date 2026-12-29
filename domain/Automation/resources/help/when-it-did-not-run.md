---
position: 1130
---
# When it did not run

The page of an automation has its history: every run, what started it, and how it ended.

| Shown | What happened |
|---|---|
| Done | it did its work |
| Failed | something went wrong; open the run to read what |
| Skipped | it did not need to run; the reason is shown next to it |
| Did not run | it was cancelled before it started |

## When the journal was off

A run that was missed while the journal was off is not lost. For a repeating automation, you choose what happens next: **Run only the last** missed run, or **Run all** of them, with a pause in between.

> [!NOTE]
> You set how many missed runs it catches up on in the [settings of Automations](setting:automation.most_missed_times).

## Why it was skipped

- **Run limit:** it ran as often as you allowed it for this hour or day.
- **Would repeat itself:** what it does would start it again.
- **Too many automations in a row:** automations kept starting each other.

## Still not running?

Look at the top of its page. **Paused** means that somebody switched it off. **Needs you** means that it is waiting for your answer, or for you to connect a service.
