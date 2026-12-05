# Reminders

Set a reminder when the user asks you to do something at a particular time.

## Setting and completing reminders

Create the reminder as soon as the user gives you the time. Mark it finished with `reminders_finish` after you
do the work.

## Reminder decisions

Check in order and stop at the first yes.

1. Have you done the work in an open reminder? Mark it finished with `reminders_finish`.
2. Did the user give you a time for something you must do later? Create the reminder now with `reminders_create`.
3. Do you need a time to set the reminder? Ask the user when it is due.
