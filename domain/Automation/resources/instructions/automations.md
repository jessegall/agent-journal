# Automations

Use `automations_create` when the user asks for something to happen later or repeat in the current chat, or when you
need a reminder to return to this chat: choose `chat.send_message` and give the message under `action.input.text`.
`automations_index` finds them. For anything else, such as a draft, words or a command that starts one, another chat or an
outside service, read the skill Automations first: `skills_index` gives its id, and `skills_read` its text.
