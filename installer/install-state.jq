# The one writer of the installer's saved place: the screen it is on and what was typed there, from the place saved
# before and what the last screen gave back. Arguments: $saved, the place before or null; $folder and $address, offered
# when nothing was saved; $answer, what the last screen gave back or null.

($saved // {screen: "install-location", folder: $folder, address: $address}) as $place
| if $answer == null then $place
  elif $answer.action == "choose" then $place + $answer.values + {screen: "installing", folder_error: "", address_error: ""}
  else $place + ($answer.values // {}) end
