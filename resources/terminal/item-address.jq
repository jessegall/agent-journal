# The address of the row or tab a user chose on a screen, or nothing when it names none.
# Arguments: $answer, what the loop gave back. Input: the screen's JSON.
[.sections[]
    | if $answer.action == "tab" then select(.type == "tabs") | .tabItems[]
      else select(.type == "list") | .items[] end
    | select(.key == $answer.key) | .href // ""]
| first // ""
