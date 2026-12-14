# Draws a screen the journal sends over the whole terminal: its sections in one column in the middle, no frame.
# Arguments: $width and $height of the terminal, $colors ("256", "16" or "no") and $theme ("dark" or "light").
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
    verb: {dark: 247, light: 59, plain: 8}
};

def fill_colour: if $theme == "dark" then 236 else 254 end;

def foreground($role):
    roles[$role] as $found
    | if $colors == "256" then "38;5;\($found[$theme])"
      elif $found.plain == null then "39"
      elif $found.plain >= 8 then "9\($found.plain - 8)"
      else "3\($found.plain)" end;

def background($filled):
    if $filled | not then ""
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

# A piece of a row: its text, its role and whether it is bold.
def piece($text; $role): {text: ($text | clean), role: $role, bold: false};
def strong($text; $role): {text: ($text | clean), role: $role, bold: true};

def length_of($pieces): [$pieces[].text | length] | add // 0;

# A row of the column: its pieces from the left, its pieces at the right edge, and whether the cursor stands on it.
def row($left; $right; $cursor): {left: $left, right: $right, cursor: $cursor};
def gap: row([]; []; false);

def header_rows($section):
    [row([strong($section.title; "title")]; []; false)]
    + (if $section.line then [row([piece($section.line; "muted")]; []; false)] else [] end);

def list_rows($section; $focus):
    ([$section.items[].label | length] | max // 0) as $longest
    | [$section.items[]
        | . as $item
        | row(
            [piece($item.label; "text")]
                + (if $item.line then [piece(" " * ($longest - ($item.label | length) + 3); "text"),
                    piece($item.line; "text")] else [] end);
            (if $item.markLabel then [piece($item.markLabel; "muted")] else [] end);
            ($focus == $item.key))];

def button_rows($section; $focus):
    [row([strong($section.label; (if $section.confirm then "danger" else "text" end))]; []; ($focus == $section.key))];

def notice_rows($section):
    ({info: "i", good: "✓", warning: "!", danger: "✕"}[$section.role] // "i") as $sign
    | [row([piece($sign; $section.role), piece("  " + $section.notice.title; "text")]; []; false)]
      + (if $section.notice.text then [row([piece("   " + $section.notice.text; "muted")]; []; false)] else [] end);

def keys_row($section):
    [$section.keys[] | [strong(.key; "key"), piece(" " + .label; "verb")]]
    | [.[0]] + [.[1:][] | [piece("   "; "verb")] + .] | add // []
    | row(.; []; false);

# A field: its label, its value or its placeholder with the caret while typing, the line under it, and its error.
def field_rows($section; $state):
    $section.field as $field
    | ($state.focus == $field.name) as $editing
    | ($state.values[$field.name] // $field.value // "") as $value
    | (if $colors == "no" then "_" else "▏" end) as $caret
    | [row([piece($field.label; "text")]; []; $editing)]
      + [row(
            (if $value == "" and ($editing | not) then [piece($field.placeholder // ""; "muted")]
             else [piece($value | .[-(column - 1):]; "text")] + (if $editing then [piece($caret; "accent")] else [] end) end);
            []; false)]
      + [row([piece((if $colors == "no" then "-" elif $editing or $section.error then "━" else "─" end) * column;
            (if $section.error then "danger" elif $editing then "accent" else "line" end))]; []; false)]
      + (if $section.error then [row([piece($section.error; "danger")]; []; false)] else [] end);

def section_rows($section; $focus; $state):
    if $section.type == "header" then header_rows($section)
    elif $section.type == "list" then list_rows($section; $focus)
    elif $section.type == "button" then button_rows($section; $focus)
    elif $section.type == "notice" then notice_rows($section)
    elif $section.type == "field" then field_rows($section; $state)
    else [] end;

# The rows of the screen: one empty row between sections, two before the keys, which stand apart and centred.
def screen_rows($screen; $focus; $state):
    [$screen.sections[] | select(.type != "keys") | section_rows(.; $focus; $state) | select(length > 0)] as $groups
    | ([$groups[0]] + [$groups[1:][] | [gap] + .] | add // [])
    + ([$screen.sections[] | select(.type == "keys") | [gap, gap, keys_row(.)]] | add // []);

def draw_row($row; $x; $cells; $centred):
    (length_of($row.left)) as $used
    | (if $centred then (($cells - $used) / 2 | floor) else 0 end) as $indent
    | (if $row.cursor then
        esc + "\($x - 3)G" + paint("text"; false; true) + (" " * ($cells + 6))
        + esc + "\($x - 2)G" + paint("accent"; true; true) + (if $colors == "no" then ">" else "›" end)
      else "" end)
    + esc + "\($x + $indent)G"
    + ([$row.left[] | paint(.role; .bold; $row.cursor) + (.text | .[:$cells])] | add // "")
    + (if ($row.right | length) > 0 then
        (length_of($row.right)) as $size
        | esc + "\($x + $cells - $size)G"
          + ([$row.right[] | paint(.role; .bold; $row.cursor) + .text] | add // "")
      else "" end)
    + reset;

. as $state
| .screen as $screen
| (.focus // "") as $focus
| screen_rows($screen; $focus; $state) as $rows
| column as $cells
| ((($width - $cells) / 2 | floor) + 1) as $x
| (([($height - ($rows | length)) / 2 | floor, 0] | max) + 1) as $top
| range(1; $height + 1) as $y
| ($rows[$y - $top] // null) as $row
| esc + "\($y);1H" + esc + "2K"
  + (if $row != null and $y >= $top then
        draw_row($row; $x; $cells; ($row.left | length) > 0 and ($row.left[0].role == "key"))
     else "" end)
