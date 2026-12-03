def esc: "\u001b[";
def paint($tone; $focus):
    if $colors == "no" then ""
    elif $focus then esc + "7;38;5;111m"
    elif $tone == "accent" then esc + "38;5;111m"
    elif $tone == "success" then esc + "38;5;114m"
    elif $tone == "warning" then esc + "38;5;215m"
    elif $tone == "error" then esc + "38;5;203m"
    elif $tone == "dim" then esc + "2m"
    elif $tone == "title" then esc + "1;38;5;111m"
    else "" end;
def clean: tostring | gsub("[\u0000-\u001f\u007f-\u009f]"; " ");
def bound($least; $most): [[$least, .] | max, $most] | min;
def output($y; $x; $cells; $tone; $focus):
    if $cells <= 0 or $y < 1 or $y > $height or $x < 1 or $x > $width then empty
    else esc + "\($y);\($x)H" + paint($tone; $focus) + (clean | .[:$cells])
        + (if $colors == "yes" then esc + "0m" else "" end)
    end;
def origin($anchor; $outer; $inner; $first; $last):
    if $anchor | contains($last) then $outer - $inner
    elif $anchor | contains($first) then 1
    else (($outer - $inner) / 2 | floor) + 1 end;
def y_offset($part; $panel; $nominal):
    ($part.at.from // "top-left") as $anchor
    | ($part.at.y // 0) as $offset
    | if $anchor | startswith("bottom") then $panel - 1 + $offset
      elif $anchor == "center" then ($panel / 2 | floor) + $offset
      elif $offset < 4 then $offset
      else (($offset - 4) * (($panel - 7) / ($nominal - 7)) | floor) + 4 end;
def x_offset($part; $panel; $nominal):
    ($part.at.from // "top-left") as $anchor
    | ($part.at.x // 0) as $offset
    | if $anchor | endswith("right") then $panel - 1 + $offset
      elif $anchor == "center" then ($panel / 2 | floor) + $offset
      else ($offset * $panel / $nominal | floor) end;
def placed($menu; $panel):
    [$menu.components | to_entries[] | .value as $part
    | $part + {
        index: .key,
        y: y_offset($part; $panel.height; $menu.panel.height),
        x: (x_offset($part; $panel.width; $menu.panel.width) | bound(1; $panel.width - 2))
    }];

def list_rows($part; $panel; $placed):
    [$placed[].y | select(. > $part.y)] | min // ($panel.height - 1)
    | . - $part.y - 1 | bound(1; $part.rows // 5);

def panel_frame($panel; $title):
    ("╭" + ("─" * ($panel.width - 2)) + "╮")
        | output($panel.y; $panel.x; $panel.width; "accent"; false),
    (($title | length) as $size
        | (" " + $title + " ") | output($panel.y; $panel.x + ([1, (($panel.width - $size - 2) / 2 | floor)] | max);
          $panel.width - 2; "title"; false)),
    (range(1; $panel.height - 1) as $row
        | (("│" | output($panel.y + $row; $panel.x; 1; "accent"; false)),
           ("│" | output($panel.y + $row; $panel.x + $panel.width - 1; 1; "accent"; false)))),
    (("╰" + ("─" * ($panel.width - 2)) + "╯")
        | output($panel.y + $panel.height - 1; $panel.x; $panel.width; "accent"; false));

def list_row($item; $selected):
    (if $item.value == $selected then "● " else "  " end)
    + $item.label
    + (if $item.badge then "  " + $item.badge else "" end)
    + (if $item.hint then "  " + $item.hint else "" end);
def draw_title($part; $y; $x; $cells):
    $part.text | output($y; $x; $cells; ($part.tone // "title"); false);
def draw_text($part; $y; $x; $cells):
    $part.text | output($y; $x; $cells; ($part.tone // ""); false);
def draw_field($part; $y; $x; $cells; $focus):
    ($part.label | output($y; $x; $cells; "dim"; false)),
    (($part.value + (if $focus then "▏" else "" end)) | output($y + 1; $x; $cells; ""; $focus));
def draw_list($part; $y; $x; $cells; $focus; $rows):
    ([0, $part.cursor - $rows + 1] | max) as $start
    | ((($part.label // "") + (if $part.fixed then " · set by --" + $part.id else "" end))
        | output($y; $x; $cells; "dim"; false)),
    (range($start; [$start + $rows, ($part.items | length)] | min) as $i
        | list_row($part.items[$i]; $part.selected)
        | output($y + $i - $start + 1; $x; $cells; (if $part.fixed then "dim" else "" end);
          $focus and $i == $part.cursor));
def draw_button($part; $y; $x; $cells; $focus):
    ("[ " + $part.text + " ]") | output($y; $x; $cells; "accent"; $focus);
def draw_hints($part; $panel; $y; $x):
    {
        choose: "↑ ↓ choose",
        next: "Tab next",
        "start-on-button": "Enter start",
        pick: "Enter select",
        back: "← back",
        leave: "Esc leave"
    } as $words
    | [$part.actions[] | $words[.]] | join(" · ")
    | if $part.at then output($y; $x; $width - $x + 1; "dim"; false)
      else output($panel.y + $panel.height; ([1, (($width - length) / 2 | floor) + 1] | max);
                  $width; "dim"; false) end;

. as $menu
| {
    width: ([$menu.panel.width, $width - 4] | min),
    height: ([$menu.panel.height, $height - 2] | min)
  } as $size
| ($size + {
    x: (origin(($menu.panel.at.from // "center"); $width; $size.width; "left"; "right")
        + ($menu.panel.at.x // 0)),
    y: (origin(($menu.panel.at.from // "center"); $height; $size.height; "top"; "bottom")
        + ($menu.panel.at.y // 0))
  }) as $panel
| if $panel.width < 14 or $panel.height < 9 then error("The terminal is too small to draw this menu")
  else
    placed($menu; $panel) as $placed
    | esc + "2J" + esc + "H",
    panel_frame($panel; $menu.panel.title),
    ($placed[] as $part
        | ($panel.y + $part.y) as $y
        | ($panel.x + $part.x) as $x
        | ($panel.width - 1 - $part.x) as $available
        | ($part.width | if type == "number" then [., $available] | min else $available end) as $cells
        | ($part.index == $menu.focus) as $focus
        | if $part.type == "title" then draw_title($part; $y; $x; $cells)
          elif $part.type == "text" then draw_text($part; $y; $x; $cells)
          elif $part.type == "field" then draw_field($part; $y; $x; $cells; $focus)
          elif $part.type == "list" then draw_list($part; $y; $x; $cells; $focus; list_rows($part; $panel; $placed))
          elif $part.type == "button" then draw_button($part; $y; $x; $cells; $focus)
          elif $part.type == "hints" then draw_hints($part; $panel; $y; $x)
          else error("Unknown menu component: " + $part.type) end)
  end
