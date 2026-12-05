# Memory

Save instructions or unfinished work you will need later.

## Keeping memories

- Use `memories_save` to save what to do, when to do it, and which task or message it came from. Save an
  unfinished promise immediately and give it weight 9.
- Use `memories_edit` when an instruction changes. Use `memories_remove` when you finish the work or the
  instruction no longer applies.

## Reviewing memories

When asked to review your memories, use `memories_list`. Choose a weight for each one and submit them together
with `memories_weigh`.

## Choosing a weight

Check these questions in order and stop at the first yes.

1. Finished or out of date? Give it weight 0.
2. Do you still owe someone work that you cannot do yet? Give it 9 until you finish.
3. Will you need it later today? Give it 7.
4. Do you need it for your current task? Give it 5.
5. Would it just be helpful to remember? Give it 1.

When referring to a saved memory, include its number, for example memory 12.

Review saved memories with `memories_list`.
