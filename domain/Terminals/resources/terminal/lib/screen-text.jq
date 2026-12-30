# The lines a terminal shows, from what a program wrote to it since the screen was last cleared. A program jumps to a place
# and draws only what changed, so the screen is kept as rows of text and each piece is written where the cursor stands.
#   jq -Rrs --argjson rows 30 -f screen-text.jq

def number($default): if . == "" or . == null then $default else (tonumber? // $default) end;

def row_text: .screen[.row] // "";

def write($text):
    (row_text) as $line
    | ($line + " " * ([.column - ($line | length), 0] | max)) as $line
    | .screen[.row] = $line[:.column] + $text + $line[.column + ($text | length):]
    | .column += ($text | length);

# The rows move up once a line begins below the last one.
def next_line:
    if .row >= $rows - 1 then .screen |= (.[1:] + [""]) else .row += 1 end;

def write_plain($text):
    reduce ($text | gsub("\r\n"; "\n\r") | splits("(?=[\r\n\u0008])|(?<=[\r\n\u0008])")) as $part (.;
        if $part == "\r" then .column = 0
        elif $part == "\n" then next_line
        elif $part == "\u0008" then .column = ([.column - 1, 0] | max)
        elif $part == "" then .
        else write($part | gsub("[[:cntrl:]]"; "")) end);

def erase_line($way):
    if $way == 0 then .screen[.row] = row_text[:.column]
    elif $way == 1 then .screen[.row] = " " * .column + row_text[.column:]
    else .screen[.row] = "" end;

def move($final; $values):
    ($values | split(";")) as $n
    | ($n[0] | number(1) | if . < 1 then 1 else . end) as $steps
    | if $final == "H" or $final == "f" then .row = $steps - 1 | .column = ($n[1] | number(1)) - 1
      elif $final == "G" then .column = $steps - 1
      elif $final == "d" then .row = $steps - 1
      elif $final == "A" or $final == "F" then .row = ([.row - $steps, 0] | max)
      elif $final == "B" or $final == "E" then .row = ([.row + $steps, $rows - 1] | min)
      elif $final == "C" then .column += $steps
      elif $final == "D" then .column = ([.column - $steps, 0] | max)
      elif $final == "K" then erase_line($n[0] | number(0))
      elif $final == "J" and ($n[0] | number(0)) == 0 then erase_line(0) | .screen = .screen[:.row + 1]
      elif $final == "J" then .screen = []
      elif $final == "X" then . as $at | write(" " * $steps) | .column = $at.column
      else . end
    | if $final == "E" or $final == "F" then .column = 0 else . end;

# What stands after an escape: a control sequence and the text behind it, a name or a picture for the terminal, or its end.
def take($piece):
    if $piece[:1] == "[" then
        ($piece | capture("^(?<whole>\\[(?<values>[0-?]*)[ -/]*(?<final>[@-~]))") // null) as $found
        | if $found == null then .
          else move($found.final; $found.values) | write_plain($piece[$found.whole | length:]) end
    elif $piece | test("^[\\]_PX^]") then
        ($piece | index("\u0007")) as $end | if $end == null then . else write_plain($piece[$end + 1:]) end
    elif $piece | test("^[()]") then write_plain($piece[2:])
    else write_plain($piece[1:]) end;

(split("\u001b[2J") | last | split("\u001b")) as $pieces
| reduce $pieces[1:][] as $piece ({row: 0, column: 0, screen: []} | write_plain($pieces[0]); take($piece))
| .screen
| map((. // "") | gsub("[│┃╭╮╰╯┌┐└┘─━]"; " ") | gsub(" +"; " ") | sub("^ "; "") | sub(" $"; ""))
| map(select(. != ""))
| .[-60:][]
