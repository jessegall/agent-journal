# Draws a screen the journal sends over the whole terminal: its sections in one column in the middle, no frame.
# Arguments: $width and $height of the terminal, $colors ("256", "16" or "no"), $glyphs ("unicode" or "ascii"), $theme
# ("dark" or "light") and $tick, the tenths of a second that turn a spinner.
# Input: the state menu-state.jq keeps: the screen's JSON, the key the cursor is on and the values typed into fields.
# Output: one line for each row of the terminal, so the loop redraws only the rows that changed.

def esc: "\u001b[";

# Whether the terminal draws only plain characters, so every sign, rule and bar is drawn from them.
def ascii: $glyphs == "ascii";

# The colour of each role, as a 256-colour number on dark and on light, and a 16-colour number by meaning.
def roles: {
    title: {dark: 254, light: 234, plain: (if $theme == "dark" then 7 else 0 end), bold: true},
    subtitle: {dark: 248, light: 238, plain: 8},
    text: {dark: 254, light: 234, plain: (if $theme == "dark" then 7 else 0 end)},
    muted: {dark: 247, light: 59, plain: 8},
    accent: {dark: 69, light: 26, plain: (if $theme == "dark" then 12 else 4 end)},
    chosen: {dark: 254, light: 234, plain: (if $theme == "dark" then 7 else 0 end), bold: true},
    disabled: {dark: 246, light: 242, plain: 8},
    good: {dark: 72, light: 29, plain: 2},
    warning: {dark: 179, light: 130, plain: 3},
    danger: {dark: 174, light: 131, plain: (if $theme == "dark" then 9 else 1 end)},
    line: {dark: 237, light: 251, plain: (if $theme == "dark" then 8 else 7 end)},
    key: {dark: 254, light: 234, plain: (if $theme == "dark" then 7 else 0 end), bold: true},
    verb: {dark: 247, light: 59, plain: 8},
    track: {dark: 237, light: 252, plain: (if $theme == "dark" then 8 else 7 end)},
    onaccent: {dark: 234, light: 231, plain: (if $theme == "dark" then 0 else 7 end), bold: true}
};

def fill_colour: if $theme == "dark" then 236 else 254 end;

def foreground($role):
    roles[$role] as $found
    | if $colors == "256" then "38;5;\($found[$theme])"
      elif $found.plain == null then "39"
      elif $found.plain >= 8 then "9\($found.plain - 8)"
      else "3\($found.plain)" end;

def track_background:
    if $colors == "256" then ";48;5;\(roles.track[$theme])"
    elif $colors == "16" then (if $theme == "dark" then ";100" else ";47" end)
    else "" end;

def background($filled):
    if $filled == "track" then track_background
    elif $filled == "accent" then (if $colors == "256" then ";48;5;\(roles.accent[$theme])" elif $colors == "16" then ";44" else "" end)
    elif $filled == "fill" then (if $colors == "256" then ";48;5;\(fill_colour)" elif $colors == "16" then ";100" else "" end)
    elif $filled | not then ""
    elif $colors == "256" then ";48;5;\(fill_colour)"
    elif $colors == "16" and $theme == "light" then ";47"
    else "" end;

def paint($role; $bold; $filled):
    if $colors == "no" then esc + (if $bold or roles[$role].bold == true then "0;1m" else "0m" end)
    else esc + "0;" + foreground($role) + background($filled)
        + (if $bold or roles[$role].bold == true then ";1" else "" end) + "m" end;

def reset: esc + "0m";

def clean: tostring | gsub("[\u0000-\u001f\u007f-\u009f]"; " ");

# The width of the text column: 52 cells, 46 to 52 from 60 to 79 columns, the width less eight cells under 60.
def column:
    if ($ARGS.named.wide // false) and $width >= 80 then [100, $width - 20] | min
    elif $width >= 80 then 52
    elif $width >= 60 then [46 + (($width - 60) * 6 / 19 | floor), 52] | min
    else [$width - 8, 10] | max end;

# A line of text as the rows of the column it fills: broken between words, and a word longer than the column, such
# as a web address, broken where the column ends.
def wrapped($width):
    if length <= $width then [.]
    else reduce (split(" ")[] | select(length > 0)) as $word ([""];
            if (.[-1] | length) == 0 then .[-1] = $word
            elif (.[-1] | length) + 1 + ($word | length) <= $width then .[-1] += " " + $word
            else . + [$word] end)
        | map(if length > $width then [range(0; length; $width) as $at | .[$at:$at + $width]] else [.] end)
        | add
    end;

def wrapped: wrapped(column);

# A piece of a row: its text, its role and whether it is bold.
def piece($text; $role): {text: ($text | clean), role: $role, bold: false};
def strong($text; $role): {text: ($text | clean), role: $role, bold: true};

def length_of($pieces): [$pieces[].text | length] | add // 0;

# The pieces cut to the cells they may fill, the last one ending in an ellipsis when something was cut.
def clipped($cells):
    . as $pieces
    | reduce $pieces[] as $piece ({pieces: [], room: $cells};
        .room as $room
        | if $room <= 0 then .
          else .pieces += [$piece + {text: ($piece.text | .[:$room])}] | .room -= ($piece.text | length) end)
    | if .room < 0 and (.pieces | length) > 0 then
        .pieces[-1].text |= (.[:-1] + (if ascii then "~" else "…" end))
      else . end
    | .pieces;

# A row of the column: its pieces from the left, its pieces at the right edge, and whether the cursor stands on it.
def spinner_frame:
    if ascii then ["|", "/", "-", "\\"][$tick % 4]
    else ["⠋", "⠙", "⠹", "⠸", "⠼", "⠴", "⠦", "⠧", "⠇", "⠏"][$tick % 10] end;

def row($left; $right; $cursor): {left: $left, right: $right, cursor: $cursor};
def gap: row([]; []; false);

# The title in bold and the line under it, both centred.
def header_rows($section):
    (if $section.isDone then [piece((if ascii then "[x]" else "✓" end); "good"), piece(" "; "text")] else [] end) as $sign
    | [row($sign + [strong($section.title; "title")]; []; false) + {centred: true}]
    + (if ($section.line // "") != "" then [$section.line | clean | wrapped | .[] | row([piece(.; "subtitle")]; []; false) + {centred: true}] else [] end);

# A check's row: its sign, its label two cells after it and its word on the right, coloured by how it stands.
def check_row($item):
    {done: ["✓", "[x]", "good", "text", "muted"], running: [spinner_frame, "[>]", "accent", "text", "accent"],
        waiting: ["·", "[ ]", "disabled", "disabled", "disabled"], failed: ["✕", "[!]", "danger", "text", "danger"]}[$item.mark]
    as [$sign, $plain, $signRole, $labelRole, $wordRole]
    | ($item.mark == "running" or $item.mark == "failed") as $strong
    | row([(if ascii then strong($plain; $signRole) else piece($sign; $signRole) end), piece(" "; "text"),
            (if $item.mark == "running" then strong($item.label; $labelRole) else piece($item.label; $labelRole) end)];
        (if $item.line then [(if $strong then strong($item.line; $wordRole) else piece($item.line; $wordRole) end)] else [] end);
        false);

# Under 60 columns a detail at the right edge moves to a row of its own under its label.
def narrowed($rows):
    if $width >= 60 then $rows
    else [$rows[] | if (.right | length) > 0 then (. + {right: []}), row(.right; []; false) else . end] end;

def is_check: .mark == "done" or .mark == "running" or .mark == "waiting" or .mark == "failed";

# An option of a choice: a filled circle for the one chosen and an empty one for the others, the name in bold a cell
# after it, and at the right edge whether it is the current choice; without colour the circle is (*) or ( ).
def option_row($item; $focus):
    ($item.mark == "chosen") as $chosen
    | (if ascii then (if $chosen then "(*)" else "( )" end) else (if $chosen then "●" else "○" end) end) as $sign
    | row([piece($sign; (if $chosen then "text" else "muted" end)), piece(" "; "text"), strong($item.label; "text")];
        [piece($item.detail // ""; "muted")];
        ($focus == $item.key));

# A row put in or left out: [✓] in Chosen for one put in, [ ] in Muted for one left out, the label bold when it is put
# in or focused, and its detail Muted at the right edge; without colour [x] or [ ].
def ticked_row($item; $focus):
    ($item.mark == "ticked") as $on
    | (if ascii then (if $on then "[x]" else "[ ]" end) else (if $on then "[✓]" else "[ ]" end) end) as $sign
    | row([piece($sign; (if $on then "chosen" else "muted" end)), piece(" "; "text"),
            (if $on or $focus == $item.key then strong($item.label; "text") else piece($item.label; "text") end)];
        [piece($item.detail // ""; "muted")];
        ($focus == $item.key));

# The rows of a list: a check with its mark, an option with its circle, or an item with its line, the focused one bold
# and, in a list that only reports, its label Muted beside its value; a list with its lines below gives each line a
# Muted line under the label, wrapped to the column, and an empty row between two such items.
def all_list_rows($section; $focus; $longest):
    [$section.items | to_entries[]
        | .key as $index
        | .value as $item
        | if ($item | is_check) then check_row($item)
          elif $item.mark == "chosen" or $item.mark == "option" then option_row($item; $focus)
          elif $item.mark == "ticked" or $item.mark == "unticked" then ticked_row($item; $focus)
          elif $section.hasLinesBelow and $item.line then
            (if $index > 0 then gap else empty end),
            row([(if $focus == $item.key then strong($item.label; "text") else piece($item.label; "text") end)];
                (if $item.detail then [piece($item.detail; "muted")] else [] end);
                ($focus == $item.key)),
            ($item.line | clean | wrapped(column - 1) | .[] | row([piece(.; "muted")]; []; false))
          else row(
            [(if $focus == $item.key then strong($item.label; "text")
              elif $section.isChoosable == false and $item.line then piece($item.label; "muted")
              else piece($item.label; "text") end)]
                + (if $item.line then [piece(" " * ($longest - ($item.label | length) + 3); "text"),
                    piece($item.line; "text")] else [] end);
            (if $item.detail then [piece($item.detail; "muted")] else [] end);
            ($focus == $item.key)) end];

# A list longer than the room it has shows the items around the cursor, each with the rows a narrow window gives it,
# how many items stand above and below, at the right which of them show, such as 6–10 of 18, and a scroll bar in the
# window's last column with its thumb where the shown items stand.
def list_rows($section; $focus; $room; $longest):
    [all_list_rows($section; $focus; $longest)[] | narrowed([.])] as $groups
    | if ([$groups[] | length] | add // 0) <= $room then [$groups[][]]
      else ([$groups[] | length] | max) as $tallest
        | ([($room - 1) / $tallest | floor, 1] | max) as $shown
        | ([$groups | to_entries[] | select(.value[0].cursor) | .key][0] // 0) as $at
        | ([[$at - ($shown / 2 | floor), 0] | max, ($groups | length) - $shown] | min) as $start
        | ($groups | length) as $count
        | ([($shown * $shown / $count + 0.5 | floor), 1] | max) as $thumb
        | (if $count > $shown then (($start * ($shown - $thumb)) / ($count - $shown) + 0.5 | floor) else 0 end) as $thumbAt
        | [$groups[$start:$start + $shown] | to_entries[]
            | .key as $at
            | (if $at >= $thumbAt and $at < $thumbAt + $thumb
               then {text: (if ascii then "#" else "┃" end), role: "muted"}
               else {text: (if ascii then "|" else "│" end), role: "line"} end) as $bar
            | .value[] | . + {scroll: $bar}]
          + [row([piece((if ascii then "^ " else "↑ " end) + "\($start) above   "
                + (if ascii then "v " else "↓ " end) + "\(($groups | length) - $start - $shown) below"; "muted")];
              [piece("\($start + 1)" + (if ascii then "-" else "–" end) + "\($start + $shown) of \($groups | length)"; "muted")];
              false)]
      end;

# A rounded frame in the role around the rows, as wide as the column, each row the gap in from its side; without
# Unicode it is drawn in plain characters.
def framed($inner; $role; $gap):
    (if ascii then ["+", "+", "+", "+", "-", "|"] else ["╭", "╮", "╰", "╯", "─", "│"] end)
        as [$topLeft, $topRight, $bottomLeft, $bottomRight, $across, $side]
    | (column - 2) as $inside
    | [row([piece($topLeft + ($across * $inside) + $topRight; $role)]; []; false)]
      + [$inner[] | row([piece($side + $gap; $role)] + .left; [piece($side; $role)]; false)]
      + [row([piece($bottomLeft + ($across * $inside) + $bottomRight; $role)]; []; false)];

# A question before a deletion: a rounded frame in Danger around its prompt in bold, what it deletes in Muted, the
# two choices side by side four cells apart with the focused one filled, and the screen's keys.
def framed($inner): framed($inner; "danger"; "   ");

def choice_mark($focused):
    piece((if $focused | not then " " elif ascii then ">" else "›" end); "accent") + {bold: true};

def choice_piece($item; $focused; $danger):
    {text: (" " + ($item.label | clean) + "  "), role: (if $danger then "danger" else "text" end), bold: $focused,
        fill: (if $focused then "accent" else "fill" end)};

def confirm_rows($section; $focus; $keys):
    ($section.items[0]) as $keep
    | ($section.items[1]) as $delete
    | ($focus == $keep.key) as $keepFocused
    | ($focus == $delete.key) as $deleteFocused
    | framed([
        gap,
        ($section.prompt | clean | wrapped(column - 8) | .[] | row([strong(.; "title")]; []; false)),
        ($section.consequence | clean | wrapped(column - 8) | .[] | row([piece(.; "muted")]; []; false)),
        gap,
        row([choice_mark($keepFocused), piece(" "; "text"), choice_piece($keep; $keepFocused; false), piece("  "; "text"),
            choice_mark($deleteFocused), piece(" "; "text"), choice_piece($delete; $deleteFocused; true)]; []; false),
        gap,
        ($keys // row([]; []; false)),
        gap
    ]);

# A button: its label with two cells of fill on each side, focused in Accent with › two cells before it; in plain
# characters [ Continue ].
def button_rows($section; $focus):
    ($focus == $section.key) as $focused
    | (if $focused then [piece((if ascii then ">" else "›" end); "accent") + {bold: true}, piece(" "; "text")]
       else [piece("  "; "text")] end) as $sign
    | (if ascii then [{text: ("[ " + $section.label + " ]"), role: "text", bold: $focused}]
       elif $focused then [{text: ("  " + $section.label + "  "), role: "onaccent", bold: true, fill: "accent"}]
       else [{text: ("  " + $section.label + "  "), role: "text", bold: false, fill: "fill"}] end) as $body
    | [row($sign + $body; []; false)];

# A notice drawn: its sign at the text column and its words two cells after it, a second line under the words in Muted;
# without colour the sign stands in brackets and the words four cells after it.
def notice_drawn($section):
    ({good: "good", warning: "warning", danger: "danger"}[$section.role] // "accent") as $role
    | (if ascii then ({good: "[x]", warning: "[!]", danger: "[!]"}[$role] // "[i]")
       else ({good: "✓", warning: "!", danger: "✕"}[$role] // "i") end) as $sign
    | (" " * (($sign | length) + 1)) as $indent
    | ($role == "accent" or $role == "warning" or $colors == "no") as $boldSign
    | ($section.notice.title | wrapped(column - ($indent | length))) as $title
    | [row([(if $boldSign then strong($sign; $role) else piece($sign; $role) end), piece(" " + $title[0]; "text")]; []; false)]
      + [$title[1:][] | row([piece($indent + .; "text")]; []; false)]
      + [$section.notice.text // empty | select(. != "") | wrapped(column - ($indent | length))[] | row([piece($indent + .; "muted")]; []; false)];

# A notice: nothing while it has no words, else drawn with its sign.
def notice_rows($section):
    if ($section.notice.title // "") == "" then [] else notice_drawn($section) end;

def keys_row($section):
    [$section.keys[] | [strong(.key; "key"), piece(" " + .label; "verb")]]
    | [.[0]] + [.[1:][] | [piece("   "; "verb")] + .] | add // []
    | row(.; []; false);

# The value of the field being typed in with the caret where the cursor stands, cut to the cells it has so the caret
# stays in view.
def caret_pieces($value; $at; $cells; $caret):
    ([$at - $cells, 0] | max) as $start
    | [piece($value[$start:$at]; "text"), piece($caret; "accent"), piece($value[$at:$start + $cells]; "text")];

# A refusal under a field: its sign at the value column and its words beside it, wrapped at the column the words start.
def error_rows($error; $valueAt; $valueCells):
    (if ascii then "[!]" else "✕" end) as $sign
    | ($valueAt + ($sign | length) + 1) as $wordsAt
    | ($error | wrapped([$valueCells - ($sign | length) - 1, 10] | max)) as $lines
    | [row([piece(" " * $valueAt; "text"), piece($sign; "danger"), piece(" " + $lines[0]; "text")]; []; false)]
      + [$lines[1:][] | row([piece(" " * $wordsAt; "text"), piece(.; "text")]; []; false)];

# A field: its label, its value or its placeholder with the caret while typing, the line under it, and its error.
# A text field: its label at the text column, its value where the longest label of the screen ends plus three cells,
# and under the value its line, Accent while it is edited and Danger when refused with the reason under it.
def field_rows($section; $state):
    $section.field as $field
    | (($section.error // "") != "") as $errored
    | ($state.focus == $field.name) as $editing
    | ($state.values[$field.name] // $field.value // "") as $value
    | (($state.label_cells // ($field.label | length)) + 3) as $valueAt
    | (column - $valueAt) as $valueCells
    | (if ascii then "_" else "▏" end) as $caret
    | (" " * ($valueAt - ($field.label | length))) as $between
    | [row([(if $editing then strong($field.label; "text") else piece($field.label; "muted") end), piece($between; "text")]
          + (if $value == "" and ($editing | not) then [piece($field.placeholder // ""; "disabled")]
             elif $editing then caret_pieces($value; ($value | length) - ($state.back // 0); $valueCells - 1; $caret)
             else [piece($value | .[-$valueCells:]; "text")] end);
          []; (if $editing then "bare" else false end))]
      + [row([piece(" " * $valueAt; "text"), piece((if ascii then "-" elif $editing or $errored then "━" else "─" end) * $valueCells;
            (if $errored then "danger" elif $editing then "accent" else "line" end))]; []; false)]
      + (if $errored then error_rows($section.error; $valueAt; $valueCells) else [] end);

# A choice: one row for each option, ● for the chosen one of a single choice and [✓] for those of a choice of several.
def choice_rows($section; $state):
    $section.field as $field
    | ($state.choices[$field.name] // $field.chosen // []) as $chosen
    | [row([piece($field.label; "text")]; []; false)]
      + [$field.options[]
        | . as $option
        | (($chosen | index($option.value)) != null) as $on
        | (if $field.type == "choice" then
            (if ascii then (if $on then "(*)" else "( )" end) else (if $on then "●" else "○" end) end)
           else (if ascii then (if $on then "[x]" else "[ ]" end) else (if $on then "[✓]" else "[ ]" end) end) end) as $sign
        | row([piece($sign; (if $on then "chosen" else "muted" end)), piece(" " + .label; (if $on then "chosen" else "text" end))];
            []; ($state.focus == "\($field.name)=\(.value)"))];

# Tabs: their labels with the open one bold, and under them a line with the open tab marked in Accent.
def tab_rows_drawn($section; $state):
    [$section.tabItems[] | .label] as $labels
    | ($section.tabItems | map(.key) | index($section.openKey)) as $open
    | [row([$section.tabItems | to_entries[]
            | (if .key > 0 then [piece("   "; "muted")] else [] end)
              + [if .value.key == $section.openKey then strong(.value.label; "text") else piece(.value.label; "muted") end]]
            | add; []; ($state.focus == $section.key))]
      + [row(([$labels[:$open][] | length + 3] | add // 0) as $before
            | [piece("─" * $before; "line"), piece("━" * ($labels[$open] | length); "accent"),
               piece("─" * ([column - $before - ($labels[$open] | length), 0] | max); "line")]; []; false)];

def tab_rows($section; $state):
    if ascii then
        [row([$section.tabItems | to_entries[]
            | (if .key > 0 then [piece("  "; "text")] else [] end)
              + [if .value.key == $section.openKey then strong("[ " + .value.label + " ]"; "text") else piece(.value.label; "text") end]]
            | add; []; ($state.focus == $section.key))]
    else tab_rows_drawn($section; $state) end;


# A bar of the cells given: whole cells and an eighth block in Accent on the bar track; without colour whole cells on a
# light shade, and in plain characters [####....].
def bar($done; $total; $cells):
    (if $total > 0 then ([$done / $total, 1] | min) else 0 end) as $part
    | if ascii then
        (($cells - 2) * $part + 0.5 | floor) as $full
        | [piece("[" + ("#" * $full) + ("." * ($cells - 2 - $full)) + "]"; "text")]
      elif $colors == "no" then
        ($cells * $part + 0.5 | floor) as $full
        | [piece(("█" * $full) + ("░" * ($cells - $full)); "text")]
      else
        ($cells * 8 * $part + 0.5 | floor) as $eighths
        | ($eighths / 8 | floor) as $full
        | ($eighths % 8) as $rest
        | ([" ", "▏", "▎", "▍", "▌", "▋", "▊", "▉"][$rest]) as $partial
        | [piece("█" * $full; "accent")]
          + (if $full < $cells then [{text: $partial, role: "accent", bold: false, track: true},
                {text: (" " * ($cells - $full - 1)), role: "track", bold: false, track: true}] else [] end)
      end;

# The time since a moment in seconds, such as 12 s, 1 min 12 s or 1 h 4 min.
def time_since($started):
    ((($ARGS.named.now // 0) - $started) | if . < 0 then 0 else floor end) as $seconds
    | if $seconds < 60 then "\($seconds) s"
      elif $seconds < 3600 then "\($seconds / 60 | floor) min \($seconds % 60) s"
      else "\($seconds / 3600 | floor) h \(($seconds % 3600) / 60 | floor) min" end;

# Progress on one row: its label in the first sixteen cells, a spinner before it for the work in hand, then its bar
# and on the right its count or percent; without a known end, no bar and the time so far on the right.
def progress_rows($section):
    16 as $labelCells
    | 10 as $valueCells
    | (($section.total | type) == "number") as $known
    | ($section.showsPercent or ($known | not)) as $turning
    | (if $colors != "no" then spinner_frame elif $known then ["[|]", "[/]", "[-]", "[\\]"][$tick % 4] else "[>]" end) as $frame
    | (if $turning then [(if $colors == "no" then strong($frame; "accent") else piece($frame; "accent") end), piece(" "; "text")] else [] end) as $mark
    | ((if ($section.done | type) == "number" then $section.done else 0 end)) as $done
    | (if $known then (if $section.showsPercent then "\($done * 100 / $section.total | floor)%"
         else "\([($done | floor) + 1, $section.total] | min) of \($section.total)" end)
       elif ($section.started | type) == "number" and ($ARGS.named.now // 0) > 0 then time_since($section.started)
       else "" end) as $value
    | (if $known then $labelCells - length_of($mark) else column - length_of($mark) - $valueCells end) as $labelRoom
    | ($section.label | clean | wrapped($labelRoom)) as $lines
    | [row($mark + [piece($lines[0] + (" " * ($labelRoom - ($lines[0] | length))); "text")]
          + (if $known then bar($done; $section.total; column - $labelCells - $valueCells) else [] end);
          (if $value == "" then [] elif $value == "100%" then [piece($value; "text")] else [piece($value; "muted")] end); false)]
      + [$lines[1:][] | row([piece(" " * length_of($mark) + .; "text")]; []; false)];

# The steps in one centred row, four cells apart, going on in a row under it when the column is too narrow: a filled dot
# and the name for a step done, the spinner and the name for the one running, an empty circle and the name muted for one
# waiting, and a cross for one that stopped; without colour [x], > and [ ].
def steps_rows($section):
    {Done: ["●", "[x]", "good", "text"], Running: [spinner_frame, ">", "accent", "text"],
        Stopped: ["✕", "[!]", "danger", "text"]} as $marks
    | [$section.steps[] | ($marks[.state] // ["○", "[ ]", "disabled", "muted"]) as [$sign, $plain, $signRole, $labelRole]
        | [(if ascii then strong($plain; $signRole) else piece($sign; $signRole) end), piece(" "; "text"),
            piece(.label; $labelRole)]] as $steps
    | reduce $steps[] as $step ([];
        if length > 0 and length_of(.[-1]) + 4 + length_of($step) <= column then .[-1] += [piece("    "; "text")] + $step
        else . + [$step] end)
    | [.[] | row(.; []; false) + {centred: true}];

# The journal's mark: an open book in the accent colour, centred; without colour in plain characters.
def mark_rows:
    (if ascii then ["+----+----+", "|    |    |", "+----+----+"] else ["╭────┬────╮", "│    │    │", "╰────┴────╯"] end)
    | [.[] | row([piece(.; "accent")]; []; false) + {centred: true}];

# Text lines in their look: plain, a lead line over muted ones, a centred greeting, bold, or a muted note; an empty
# line is left out.
# The line with each {field.<name>} mark as the field holds it now, and {field.<name>.host} without its port, so a note
# follows what is typed.
def typed_into($state):
    gsub("\\{field\\.(?<name>[a-z_]+)(?<part>\\.host)?\\}";
        ($state.typed[.name] // "") as $value
        | if .part then ($value | sub(":[0-9]*$"; "")) else $value end);

# A boxed note: its lines muted and wrapped inside a rounded muted frame, each field mark as the field holds it now;
# nothing when it has no lines.
def boxed_rows($section; $state):
    [$section.lines[] | typed_into($state) | clean | select(. != "")] as $lines
    | if $lines == [] then []
      else [$lines[] | wrapped(column - 6)[] | row([piece(.; "muted")]; []; false)] | framed(.; "muted"; " ") end;

def text_rows($section; $state):
    ($section.look // "plain") as $look
    | if $look == "boxed" then boxed_rows($section; $state) else
    [$section.lines | to_entries[] | .key as $at | .value | clean | select(. != "") | wrapped[]
        | (if $look == "note" or (($look == "lead" or $look == "greeting") and $at > 0) then "muted" else "text" end) as $role
        | row([(if $look == "strong" then strong(.; $role) else piece(.; $role) end)]; []; false)
        + (if $look == "greeting" then {centred: true} else {} end)] end;

# The details: their title in capitals, then each line as its source, muted in a column as wide as the longest source
# and two cells, and its message, padded with empty lines to the section's height while they are open, so the screen
# keeps its height; nothing while they are closed.
def details_rows($section; $room):
    (($section.lines | type) == "array") as $isOpen
    | ($section.height // 0) as $fixed
    | ([$room - 1, 1] | max) as $fits
    | (if $fixed > 0 then [$fixed, $fits] | min else $fits end) as $shown
    | (if $isOpen then $section.lines[-$shown:] else [] end) as $lines
    | (if $fixed > 0 then $shown - ($lines | length) else 0 end) as $padding
    | if ($isOpen | not) or (($lines | length) + $padding) == 0 then []
      else (([$lines[].source // "" | length] | max // 0) + 2) as $sourceCells
        | [row([strong($section.title | ascii_upcase; "muted")]; []; false)]
          + [$lines[] | row([piece((.source // "") + (" " * ($sourceCells - ((.source // "") | length))); "muted"),
                piece((.text // "") | clean | .[:(column - $sourceCells)]; "text")]; []; false)]
          + [range($padding) | row([piece(""; "text")]; []; false)]
      end;

def section_rows($section; $focus; $state):
    if $section.type == "mark" then mark_rows
    elif $section.type == "space" then [gap]
    elif $section.type == "details" then details_rows($section; $state.details_room // 1000)
    elif $section.type == "header" then header_rows($section)
    elif $section.type == "list" then list_rows($section; $focus; $state.room; $state.list_label_cells)
    elif $section.type == "button" then button_rows($section; $focus)
    elif $section.type == "confirm" then confirm_rows($section; $focus; $state.keys_inside)
    elif $section.type == "notice" then notice_rows($section)
    elif $section.type == "text" then text_rows($section; $state)
    elif $section.type == "field" and ($section.field.type == "choice" or $section.field.type == "choices") then choice_rows($section; $state)
    elif $section.type == "field" then field_rows($section; $state)
    elif $section.type == "tabs" then tab_rows($section; $state)
    elif $section.type == "progress" then progress_rows($section)
    elif $section.type == "steps" then steps_rows($section)
    else [] end;

# The rows of the screen: one empty row between sections, two before the keys, which stand apart and centred.

# The longest label of the screen's list items that have a value beside them, so those values start in one column.
def list_label_cells($screen):
    [$screen.sections[] | select(.type == "list") | .items[] | select((is_check | not) and (.line // "") != "") | .label
        | length] | max // 0;

def screen_rows($screen; $focus; $state):
    ([$screen.sections[] | select(.type == "field") | .field.label | length] | max // 0) as $labelCells
    | ([$screen.sections[] | select(.type == "keys") | keys_row(.)] | first) as $keysInside
    | (([$screen.sections[] | select(.type == "field") | {key: .field.name, value: (.field.value // "")}] | from_entries)
        + (if ($state.values | type) == "object" then $state.values else {} end)) as $typed
    | ($state + {label_cells: $labelCells, keys_inside: $keysInside, list_label_cells: list_label_cells($screen), typed: $typed})
        as $fieldState
    | [$screen.sections[] | select(.type != "keys")
        | {field: (.type == "field"), header: (.type == "header"), space: (.type == "space"),
            rows: narrowed(section_rows(.; $focus; $fieldState))}
        | select(.rows | length > 0)]
    | (if length > 0 and last.space then .[:-1] else . end) as $groups
    # Fields follow each other without an empty row, the line under a field being the separation, the header stands
    # two empty rows above what follows it, and a space is one more empty row with nothing after it.
    | ([$groups[0].rows] + [range(1; $groups | length) as $at
        | (if $groups[$at].field and $groups[$at - 1].field then []
           elif $groups[$at - 1].space then []
           elif $groups[$at - 1].header then [gap, gap]
           else [gap] end) + $groups[$at].rows] | add // [])
    + (if any($screen.sections[]; .type == "confirm") then []
       else ([$screen.sections[] | select(.type == "keys") | [gap, gap, keys_row(.)]] | add // []) end);

def draw_row($row; $x; $cells; $centred):
    (length_of($row.left)) as $used
    | (if $centred then (($cells - $used) / 2 | floor) else 0 end) as $indent
    | (if $row.cursor == "bare" then
        esc + "\($x - 2)G" + paint("accent"; true; false) + (if ascii then ">" else "›" end)
      elif $row.cursor then
        esc + "\($x - 3)G" + paint("text"; false; true) + (" " * ($cells + 6))
        + esc + "\($x - 2)G" + paint("accent"; true; true)
        + (if $row.cursor == "pending" then spinner_frame elif ascii then ">" else "›" end)
      else "" end)
    + esc + "\($x + $indent)G"
    + ((if ($row.right | length) > 0 then $cells - length_of($row.right) - 2 else $cells end) as $room
        | [$row.left | clipped($room)[] | paint(.role; .bold; (if .fill then .fill elif .track then "track" elif $row.cursor == "bare" then false else $row.cursor end)) + .text] | add // "")
    + (if ($row.right | length) > 0 then
        (length_of($row.right)) as $size
        | esc + "\($x + $cells - $size)G"
          + ([$row.right[] | paint(.role; .bold; $row.cursor) + .text] | add // "")
      else "" end)
    + (if $row.scroll then esc + "\($width)G" + paint($row.scroll.role; false; false) + $row.scroll.text else "" end)
    + reset;

. as $given
| .screen as $screen
| ($given + {room: 1000}) as $measure
| ([$screen.sections[] | select(.type != "list" and .type != "keys" and .type != "details")
    | narrowed(section_rows(.; ($given.focus // ""); $measure)) | length] | add // 0) as $others
| ([$screen.sections[] | select(.type == "details") | details_rows(.; 1000) | length] | add // 0) as $detailRows
| ([$screen.sections[] | select(.type == "list")] | length) as $lists
| ([$screen.sections[] | select(.type != "keys")] | length) as $groups
| ([$screen.sections[] | select(.type == "keys")] | length * 3) as $keyRows
| ($height - 4 - $others - $detailRows - ($groups - 1) - $keyRows) as $listRoom
| ([$screen.sections[] | select(.type == "list") | narrowed(all_list_rows(.; ""; list_label_cells($screen))) | length] | add // 0)
    as $listRows
| (if $lists == 0 or $listRows <= $listRoom then 1000 else ([$listRoom / $lists | floor, 3] | max) end) as $room
| ([$listRows, $room * $lists] | min) as $listShown
# A log takes what is left after the title, the other sections and the keys, so the key line never falls off.
| ([$height - 2 - $others - $listShown - ($groups - 1) - $keyRows, 3] | max) as $detailsRoom
| ($given + {room: $room, details_room: $detailsRoom}) as $state
| (.focus // "") as $focus
# After Enter the screen waits for the next one without its buttons and keys: the chosen row with the progress spinner in
# front of it, or a spinner with the screen's waiting text where the buttons stood.
| (if $given.pending then $screen | .sections |= map(select(.type != "button" and .type != "confirm" and .type != "keys"))
   else $screen end) as $drawn
| screen_rows($drawn; $focus; $state) as $shown
| (if $given.pending and any($shown[]; .cursor) then [$shown[] | if .cursor then .cursor = "pending" else . end]
   elif $given.pending then $shown + [gap, gap, (row([piece(spinner_frame + "  " + ($screen.waitingText // ""); "muted")]; []; false) + {centred: true})]
   else $shown end) as $rows
| column as $cells
| ((($width - $cells) / 2 | floor) + 1) as $x
| (([($height - ($rows | length)) / 2 | floor, 0] | max) + 1) as $top
| range(1; $height + 1) as $y
| ($rows[$y - $top] // null) as $row
| esc + "\($y);1H" + esc + "2K"
  + (if $row != null and $y >= $top then
        draw_row($row; $x; $cells; ($row.centred // false) or (($row.left | length) > 0 and ($row.left[0].role == "key")))
     else "" end)
