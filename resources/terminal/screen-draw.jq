# Draws a screen the journal sends over the whole terminal: its sections in one column in the middle, no frame.
# Arguments: $width and $height of the terminal, $colors ("256", "16" or "no"), $theme ("dark" or "light") and $tick,
# the tenths of a second that turn a spinner.
# Input: the state menu-state.jq keeps: the screen's JSON, the key the cursor is on and the values typed into fields.
# Output: one line for each row of the terminal, so the loop redraws only the rows that changed.

def esc: "\u001b[";

# The colour of each role, as a 256-colour number on dark and on light, and a 16-colour number by meaning.
def roles: {
    title: {dark: 254, light: 234, plain: null, bold: true},
    text: {dark: 254, light: 234, plain: null},
    muted: {dark: 247, light: 59, plain: 8},
    accent: {dark: 69, light: 26, plain: (if $theme == "dark" then 12 else 4 end)},
    chosen: {dark: 254, light: 234, plain: null, bold: true},
    disabled: {dark: 246, light: 242, plain: 8},
    good: {dark: 72, light: 29, plain: 2},
    warning: {dark: 179, light: 130, plain: 3},
    danger: {dark: 174, light: 131, plain: (if $theme == "dark" then 9 else 1 end)},
    line: {dark: 237, light: 251, plain: 8},
    key: {dark: 254, light: 234, plain: null, bold: true},
    verb: {dark: 247, light: 59, plain: 8},
    track: {dark: 237, light: 252, plain: 8}
};

def fill_colour: if $theme == "dark" then 236 else 254 end;

def foreground($role):
    roles[$role] as $found
    | if $colors == "256" then "38;5;\($found[$theme])"
      elif $found.plain == null then "39"
      elif $found.plain >= 8 then "9\($found.plain - 8)"
      else "3\($found.plain)" end;

def track_background:
    if $colors == "256" then ";48;5;\(roles.track[$theme])" elif $colors == "16" then ";100" else "" end;

def background($filled):
    if $filled == "track" then track_background
    elif $filled | not then ""
    elif $colors == "256" then ";48;5;\(fill_colour)"
    elif $colors == "16" and $theme == "light" then ";47"
    else "" end;

def paint($role; $bold; $filled):
    if $colors == "no" then (if $bold then esc + "1m" else "" end)
    else esc + "0;" + foreground($role) + background($filled)
        + (if $bold or roles[$role].bold == true then ";1" else "" end) + "m" end;

def reset: if $colors == "no" then esc + "0m" else esc + "0m" end;

def clean: tostring | gsub("[\u0000-\u001f\u007f-\u009f]"; " ");

# The width of the text column: 52 cells, 46 to 52 from 60 to 79 columns, the width less eight cells under 60.
def column:
    if $width >= 80 then 52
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

# A row of the column: its pieces from the left, its pieces at the right edge, and whether the cursor stands on it.
def row($left; $right; $cursor): {left: $left, right: $right, cursor: $cursor};
def gap: row([]; []; false);

# The title in bold and the line under it, both centred.
def header_rows($section):
    [row([strong($section.title; "title")]; []; false) + {centred: true}]
    + (if $section.line then [$section.line | clean | wrapped | .[] | row([piece(.; "muted")]; []; false) + {centred: true}] else [] end);

def all_list_rows($section; $focus):
    ([$section.items[].label | length] | max // 0) as $longest
    | [$section.items[]
        | . as $item
        | row(
            [piece($item.label; "text")]
                + (if $item.line then [piece(" " * ($longest - ($item.label | length) + 3); "text"),
                    piece($item.line; "text")] else [] end);
            (if $item.markLabel then [piece($item.markLabel; "muted")] else [] end);
            ($focus == $item.key))];

# A list longer than the room it has shows the rows around the cursor, and how many stand above and below.
def list_rows($section; $focus; $room):
    all_list_rows($section; $focus) as $rows
    | if ($rows | length) <= $room then $rows
      else ([$rows | to_entries[] | select(.value.cursor) | .key][0] // 0) as $at
        | ($room - 1) as $shown
        | ([[$at - ($shown / 2 | floor), 0] | max, ($rows | length) - $shown] | min) as $start
        | $rows[$start:$start + $shown]
          + [row([piece((if $colors == "no" then "^ " else "↑ " end) + "\($start) above   "
                + (if $colors == "no" then "v " else "↓ " end) + "\(($rows | length) - $start - $shown) below"; "muted")]; []; false)]
      end;

def button_rows($section; $focus):
    [row([strong($section.label; "text")]; []; ($focus == $section.key))];

def notice_rows($section):
    ({info: "i", good: "✓", warning: "!", danger: "✕"}[$section.role] // "i") as $sign
    | [row([piece($sign; $section.role), piece("  " + $section.notice.title; "text")]; []; false)]
      + [$section.notice.text // empty | wrapped(column - 3)[] | row([piece("   " + .; "muted")]; []; false)];

def keys_row($section):
    [$section.keys[] | [strong(.key; "key"), piece(" " + .label; "verb")]]
    | [.[0]] + [.[1:][] | [piece("   "; "verb")] + .] | add // []
    | row(.; []; false);

# A field: its label, its value or its placeholder with the caret while typing, the line under it, and its error.
def field_rows($section; $state):
    $section.field as $field
    | (($section.error // "") != "") as $errored
    | ($state.focus == $field.name) as $editing
    | ($state.values[$field.name] // $field.value // "") as $value
    | (if $colors == "no" then "_" else "▏" end) as $caret
    | [row([piece($field.label; "text")]; []; $editing)]
      + [row(
            (if $value == "" and ($editing | not) then [piece($field.placeholder // ""; "muted")]
             else [piece($value | .[-(column - 1):]; "text")] + (if $editing then [piece($caret; "accent")] else [] end) end);
            []; false)]
      + [row([piece((if $colors == "no" then "-" elif $editing or $errored then "━" else "─" end) * column;
            (if $errored then "danger" elif $editing then "accent" else "line" end))]; []; false)]
      + (if $errored then [row([piece($section.error; "danger")]; []; false)] else [] end);

# A choice: one row for each option, ● for the chosen one of a single choice and [✓] for those of a choice of several.
def choice_rows($section; $state):
    $section.field as $field
    | ($state.choices[$field.name] // $field.chosen // []) as $chosen
    | [row([piece($field.label; "text")]; []; false)]
      + [$field.options[]
        | . as $option
        | (($chosen | index($option.value)) != null) as $on
        | (if $field.type == "choice" then
            (if $colors == "no" then (if $on then "(*)" else "( )" end) else (if $on then "●" else "○" end) end)
           else (if $colors == "no" then (if $on then "[x]" else "[ ]" end) else (if $on then "[✓]" else "[ ]" end) end) end) as $sign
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
    if $colors == "no" then
        [row([$section.tabItems | to_entries[]
            | (if .key > 0 then [piece("  "; "text")] else [] end)
              + [if .value.key == $section.openKey then strong("[ " + .value.label + " ]"; "text") else piece(.value.label; "text") end]]
            | add; []; ($state.focus == $section.key))]
    else tab_rows_drawn($section; $state) end;


# A bar of the cells given: whole cells and an eighth block in Accent on the bar track; without colour [####....].
def bar($done; $total; $cells):
    (if $total > 0 then ([$done / $total, 1] | min) else 0 end) as $part
    | if $colors == "no" then
        (($cells - 2) * $part + 0.5 | floor) as $full
        | [piece("[" + ("#" * $full) + ("." * ($cells - 2 - $full)) + "]"; "text")]
      else
        ($cells * 8 * $part + 0.5 | floor) as $eighths
        | ($eighths / 8 | floor) as $full
        | ($eighths % 8) as $rest
        | ([" ", "▏", "▎", "▍", "▌", "▋", "▊", "▉"][$rest]) as $partial
        | [piece("█" * $full; "accent")]
          + (if $full < $cells then [{text: $partial, role: "accent", bold: false, track: true},
                {text: (" " * ($cells - $full - 1)), role: "track", bold: false, track: true}] else [] end)
      end;

def spinner_frame:
    if $colors == "no" then ["|", "/", "-", "\\"][$tick % 4]
    else ["⠋", "⠙", "⠹", "⠸", "⠼", "⠴", "⠦", "⠧", "⠇", "⠏"][$tick % 10] end;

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

def section_rows($section; $focus; $state):
    if $section.type == "header" then header_rows($section)
    elif $section.type == "list" then list_rows($section; $focus; $state.room)
    elif $section.type == "button" then button_rows($section; $focus)
    elif $section.type == "notice" then notice_rows($section)
    elif $section.type == "text" then [$section.lines[] | wrapped[] | row([piece(.; "text")]; []; false)]
    elif $section.type == "field" and ($section.field.type == "choice" or $section.field.type == "choices") then choice_rows($section; $state)
    elif $section.type == "field" then field_rows($section; $state)
    elif $section.type == "tabs" then tab_rows($section; $state)
    elif $section.type == "progress" then progress_rows($section)
    else [] end;

# The rows of the screen: one empty row between sections, two before the keys, which stand apart and centred.
# Under 60 columns a detail at the right edge moves to a row of its own under its label.
def narrowed($rows):
    if $width >= 60 then $rows
    else [$rows[] | if (.right | length) > 0 then (. + {right: []}), row(.right; []; false) else . end] end;

def screen_rows($screen; $focus; $state):
    [$screen.sections[] | select(.type != "keys") | narrowed(section_rows(.; $focus; $state)) | select(length > 0)] as $groups
    | ([$groups[0]] + [$groups[1:][] | [gap] + .] | add // [])
    + ([$screen.sections[] | select(.type == "keys") | [gap, gap, keys_row(.)]] | add // []);

def draw_row($row; $x; $cells; $centred):
    (length_of($row.left)) as $used
    | (if $centred then (($cells - $used) / 2 | floor) else 0 end) as $indent
    | (if $row.cursor then
        esc + "\($x - 3)G" + paint("text"; false; true) + (" " * ($cells + 6))
        + esc + "\($x - 2)G" + paint("accent"; true; true)
        + (if $row.cursor == "pending" then spinner_frame elif $colors == "no" then ">" else "›" end)
      else "" end)
    + esc + "\($x + $indent)G"
    + ([$row.left[] | paint(.role; .bold; (if .track then "track" else $row.cursor end)) + (.text | .[:$cells])] | add // "")
    + (if ($row.right | length) > 0 then
        (length_of($row.right)) as $size
        | esc + "\($x + $cells - $size)G"
          + ([$row.right[] | paint(.role; .bold; $row.cursor) + .text] | add // "")
      else "" end)
    + reset;

. as $given
| .screen as $screen
| ($given + {room: 1000}) as $measure
| ([$screen.sections[] | select(.type != "list" and .type != "keys") | section_rows(.; ($given.focus // ""); $measure) | length] | add // 0) as $others
| ([$screen.sections[] | select(.type == "list")] | length) as $lists
| ([$screen.sections[] | select(.type != "keys")] | length) as $groups
| ([$screen.sections[] | select(.type == "keys")] | length * 3) as $keyRows
| ($given + {room: (if $lists > 0 then ([($height - 8 - $others - ($groups - 1) - $keyRows) / $lists | floor, 3] | max) else 1000 end)}) as $state
| (.focus // "") as $focus
| screen_rows($screen; $focus; $state) as $shown
# After Enter the chosen row waits for the next screen with the progress spinner in front of it.
| (if $given.pending then [$shown[] | if .cursor then .cursor = "pending" else . end] else $shown end) as $rows
| column as $cells
| ((($width - $cells) / 2 | floor) + 1) as $x
| (([($height - ($rows | length)) / 2 | floor, 0] | max) + 1) as $top
| range(1; $height + 1) as $y
| ($rows[$y - $top] // null) as $row
| esc + "\($y);1H" + esc + "2K"
  + (if $row != null and $y >= $top then
        draw_row($row; $x; $cells; ($row.centred // false) or (($row.left | length) > 0 and ($row.left[0].role == "key")))
     else "" end)
