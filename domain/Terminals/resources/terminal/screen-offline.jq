# The screen shown while the journal does not answer: the offline screen's title, its notice, Try again and Quit, with the
# progress and the values of the screen that was open kept as they were, as its keys still read them; nothing can be
# confirmed until the journal is back.
# Input: the screen that was open. Arguments: $offline, the offline screen with its marks filled.

[.sections[] | select(.type == "progress")] as $progress
| (.values // {}) as $values
| $offline
| .values = $values
| .sections = ([.sections[] | select(.type == "header" or .type == "text" or .type == "notice")] + $progress
    + [.sections[] | select(.type == "list" or .type == "keys")])
