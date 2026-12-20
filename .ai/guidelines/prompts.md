# Prompts stand in a prompts file

A prompt is a text that is sent to an agent: what a state tells it, why it is refused a tool or a stop, a notice it gets,
and what a disposable agent is asked. Every prompt stands in a language file of its own, and no other text stands there.

- The prompts of a domain stand in `domain/<Name>/lang/en/prompts.php`, those of the app in `lang/en/prompts.php`. The
  engine loads them with the language file beside them.
- A prompt is looked up by its owner, `prompts` and its name: `name` in `domain/Chat/lang/en/prompts.php` is
  `__('chat.prompts.name', ['message' => $body])`. The name says what the agent is told, in one to four words, without dots:
  `weigh_before_stop`, `message_waiting`.
- A text for a user never stands there, also when a state sends it: a notice to a profile's owner stands under `notices`
  of the domain's own language file. The description of an MCP tool and the refusal a command throws are no prompts.
- A method that gives a prompt outside a state, a `ContextLine`, a `StateResponse` or an `AgentNotice` has `prompt` or
  `refusal` in its name, such as `namePrompt()`.
- Write a prompt as an instruction: say what to do and when, in plain words.
- Instructions and skills stay whole Markdown files in `resources/instructions` and `resources/skills`.
- `PromptTextValidator` finds a text for an agent that stands elsewhere, and a prompt that no agent gets. Move one with
  `php tools/refactor move-text-keys tasks.old.key:tasks.prompts.name --apply`.
