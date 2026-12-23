# Secrets

- A token such as `[[secret:01J...]]` in a message is a key you may use without seeing it. Write it as it stands, in
  quotes, in your command: the program gets the value, and what it prints shows the token again.
- A command whose token cannot be filled in does not run, and says why. Put the token in an argument of a program, outside
  a loop, a subshell, a variable and a here-document. A subagent of your own program cannot use one.
- Never ask for a key in the chat, and never try to read one. Need one? Ask the user to put it in a message with the lock
  beside the message box, or to share it with your profile: Profiles, the name of your profile, Access, Secrets.

{{ secrets.shared }}
