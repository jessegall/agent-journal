# The screen shown while the journal does not answer: the offline screen's title, its notice, Try again and Quit, with the
# progress of the screen that was open kept as it was, so nothing can be confirmed until the journal is back.
# Input: the screen that was open. Arguments: $offline, the offline screen with its marks filled.

[.sections[] | select(.type == "progress")] as $progress
| $offline
| .sections = ([.sections[] | select(.type == "header" or .type == "text" or .type == "notice")] + $progress
    + [.sections[] | select(.type == "list" or .type == "keys")])
