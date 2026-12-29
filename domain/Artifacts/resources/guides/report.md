# The guide for a report

**Begin with the answer.** The title says what came out, not what was looked at. Under it three lines at most: what, how
sure, what now.

**One chart, one point.** Its title says the point. Bars to compare, a line for time, a table when the exact number
matters. No pie with more than three parts, no two scales in one chart, an axis of bars from zero.

**Draw charts as SVG in the page,** so they are there without a script. Name the parts beside them, not in a list of
colours somewhere else. Say the unit. Round to what matters.

**Every figure has a source.** Read it, count it, and write down where and when. What you did not measure is not in the
report. What you suppose stands there as a supposition. List each source in `sources` of `artifact.json` with a key,
what it is and when you read it, and mark its figures: `<data value="1240" data-source="orders">1,240</data>`.

**Say what it does not show.** One short part at the end: what is missing, how old it is, what could be otherwise.

**It is read on paper and on a phone** too: one column, nothing that shows only under a mouse.

**Then go over it once** as somebody who sees it for the first time, and repair what you find.

## What stays

- Text, tables, fields and SVG. Styles in `style.css`. Fonts as WOFF2 in `fonts/`.
- No script runs. No link leads anywhere: leave `href` out.
- No pictures yet: draw them as SVG.
- Draw an icon once as a `symbol`, and use it with `<use href="#name">`.
- Nothing from outside.
