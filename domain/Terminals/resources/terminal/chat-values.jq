# What a new chat starts with: the start screen's choices and the chat's name. The name the screen gave is kept, and
# $name stands in when it gave none. A model or effort given on the command line is only the screen's default, so what
# was chosen there wins.
# Argument: $name. Input: the choices.
. + {name: (if (.name // "") != "" then .name else $name end)}
