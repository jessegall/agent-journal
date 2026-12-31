<?php

declare(strict_types=1);

namespace Domain\Artifacts\Release;

/**
 * The words CSS itself gives: its properties, values, colors, functions, units and the elements it selects.
 */
final class CssWords
{
    private const string WORDS = <<<'WORDS'
        % -n -n- a abbr above abs absolute accent-color accentcolor accentcolortext acos acronym activetext add
        additive address aliceblue align-content align-items align-self all allow-end alpha alternate
        alternate-reverse always anchor anchor-size and annotation antialiased antiquewhite anywhere appearance aqua
        aquamarine arabic-indic area armenian article aside asin aspect-ratio at atan atan2 attr audio auto auto-fill
        auto-fit avoid avoid-column avoid-page azure b backdrop-filter backface-visibility background
        background-attachment background-blend-mode background-clip background-color background-image
        background-origin background-position background-position-x background-position-y background-repeat
        background-size backwards balance base baseline bdi bdo behind beige below bevel big bisque black
        blanchedalmond blink block block-end block-size block-start blockquote blue blueviolet blur body bold bolder
        border border-block border-block-color border-block-end border-block-end-color border-block-end-style
        border-block-end-width border-block-start border-block-start-color border-block-start-style
        border-block-start-width border-block-style border-block-width border-bottom border-bottom-color
        border-bottom-left-radius border-bottom-right-radius border-bottom-style border-bottom-width border-box
        border-collapse border-color border-end-end-radius border-end-start-radius border-image border-image-outset
        border-image-repeat border-image-slice border-image-source border-image-width border-inline
        border-inline-color border-inline-end border-inline-end-color border-inline-end-style border-inline-end-width
        border-inline-start border-inline-start-color border-inline-start-style border-inline-start-width
        border-inline-style border-inline-width border-left border-left-color border-left-style border-left-width
        border-radius border-right border-right-color border-right-style border-right-width border-spacing
        border-start-end-radius border-start-start-radius border-style border-top border-top-color
        border-top-left-radius border-top-right-radius border-top-style border-top-width border-width both bottom
        box-decoration-break box-orient box-shadow box-sizing br break-after break-all break-before break-inside
        break-spaces break-word brightness brown bullets burlywood butt button buttonborder buttonface buttontext
        cadetblue calc canvas canvastext cap capitalize caption caption-side caret-color center central ch
        character-variant chartreuse chocolate circle cite cjk-decimal clamp clear clip clip-path clip-rule clippath
        clone close-quote closest closest-corner closest-side cm code col col-resize colgroup collapse color
        color-burn color-dodge color-interpolation color-mix column column-count column-fill column-gap column-reverse
        column-rule column-rule-color column-rule-style column-rule-width column-span column-width columns
        common-ligatures compact condensed conic-gradient contain content content-box content-visibility contents
        context-menu contrast copy coral corner cornflowerblue cornsilk cos counter counter-increment counter-reset
        counter-set counters cover cqb cqh cqi cqmax cqmin cqw crimson crisp-edges crosshair cubic-bezier currentcolor
        cursive cursor cx cy cyan d darkblue darkcyan darken darkgoldenrod darkgray darkgreen darkgrey darkkhaki
        darkmagenta darkolivegreen darkorange darkorchid darkred darksalmon darkseagreen darkslateblue darkslategray
        darkslategrey darkturquoise darkviolet dashed data datalist dd decimal decimal-leading-zero decreasing
        deeppink deepskyblue default defs deg del dense desc details dfn diagonal-fractions dialog difference digits
        dimgray dimgrey dir direction disc disclosure-closed disclosure-open display display-p3 distribute div dl
        dodgerblue dominant-baseline dot dotted double double-circle dpcm dpi dppx drop-shadow dt dvb dvh dvi dvmax
        dvmin dvw e-resize each-line ease ellipse ellipsis em embed emoji empty-cells end even evenodd ew-resize ex
        exclude exclusion exp expanded extra-condensed extra-expanded fallback fangsong fantasy farthest
        farthest-corner farthest-side feblend fecolormatrix fecomposite fedropshadow feflood fegaussianblur femerge
        femergenode femorphology feoffset feturbulence field fieldset fieldtext figcaption figure fill fill-box
        fill-opacity fill-rule filled filter firebrick first fit-content fixed flat flex flex-basis flex-direction
        flex-end flex-flow flex-grow flex-shrink flex-start flex-wrap float floralwhite flow flow-root font
        font-display font-family font-feature-settings font-kerning font-language-override font-optical-sizing
        font-size font-size-adjust font-smoothing font-stretch font-style font-synthesis font-variant
        font-variant-alternates font-variant-caps font-variant-east-asian font-variant-ligatures font-variant-numeric
        font-variant-position font-variation-settings font-weight footer foreignobject forestgreen form format
        forwards fr from from-font fuchsia full-width g gainsboro gap geometricprecision georgian ghostwhite gold
        goldenrod grab grabbing grad gray grayscale graytext green greenyellow grey grid grid-area grid-auto-columns
        grid-auto-flow grid-auto-rows grid-column grid-column-end grid-column-gap grid-column-start grid-gap grid-row
        grid-row-end grid-row-gap grid-row-start grid-template grid-template-areas grid-template-columns
        grid-template-rows groove h1 h2 h3 h4 h5 h6 hanging hanging-punctuation hard-light head header hebrew height
        help hgroup hidden hide high-quality highlight highlighttext hiragana honeydew horizontal horizontal-tb
        hotpink hr hsl hsla html hue hue-rotate hwb hyphens hypot hz i ic icon ideographic iframe image
        image-rendering image-set img important in increasing indianred indigo infinite inherit initial inline
        inline-axis inline-block inline-end inline-flex inline-grid inline-size inline-start inline-table input ins
        inset inset-block inset-block-end inset-block-start inset-inline inset-inline-end inset-inline-start inside
        inter-character inter-word intersect invert isolate isolation italic ivory justify justify-content
        justify-items justify-self katakana kbd keep-all khaki khz lab label landscape large larger last last-baseline
        lavender lavenderblush lawngreen lch left legacy legend lemonchiffon letter-spacing lh li lightblue lightcoral
        lightcyan lighten lighter lightgoldenrodyellow lightgray lightgreen lightgrey lightpink lightsalmon
        lightseagreen lightskyblue lightslategray lightslategrey lightsteelblue lightyellow lime limegreen line
        line-break line-clamp line-height line-through linear linear-gradient lineargradient linen lining-nums link
        linktext list-item list-style list-style-image list-style-position list-style-type local log longer loose
        lower-alpha lower-greek lower-latin lower-roman lowercase ltr luminance luminosity lvb lvh lvi lvmax lvmin lvw
        magenta main manipulation manual map margin margin-block margin-block-end margin-block-start margin-bottom
        margin-inline margin-inline-end margin-inline-start margin-left margin-right margin-top mark marker marker-end
        marker-mid marker-start marktext maroon mask mask-image mask-position mask-repeat mask-size mask-type
        match-parent math mathematical matrix matrix3d max max-block-size max-content max-height max-inline-size
        max-width medium mediumaquamarine mediumblue mediumorchid mediumpurple mediumseagreen mediumslateblue
        mediumspringgreen mediumturquoise mediumvioletred menu message-box meta meter middle midnightblue min
        min-block-size min-content min-height min-inline-size min-width minmax mintcream mirror mistyrose miter
        mix-blend-mode mixed mm moccasin mod monospace move ms multiply n n- n-resize nav navajowhite navy ne-resize
        nesw-resize no-close-quote no-drop no-open-quote no-preference no-repeat none normal noscript not not-allowed
        nowrap ns-resize nw-resize nwse-resize object object-fit object-position oblique odd of off offset oklab oklch
        ol oldlace oldstyle-nums olive olivedrab on only opacity open open-quote opentype optgroup optimizelegibility
        optimizequality optimizespeed option or orange orangered orchid order ordinal orientation ornaments orphans
        osx-font-smoothing outline outline-color outline-offset outline-style outline-width output outset outside over
        overflow overflow-anchor overflow-wrap overflow-x overflow-y overlay overline overscroll-behavior
        overscroll-behavior-x overscroll-behavior-y p padding padding-block padding-block-end padding-block-start
        padding-bottom padding-box padding-inline padding-inline-end padding-inline-start padding-left padding-right
        padding-top page-break-after page-break-before page-break-inside paint-order painted palegoldenrod palegreen
        paleturquoise palevioletred pan-x pan-y papayawhip path pattern paused pc peachpuff perspective
        perspective-origin peru picture pink place-content place-items place-self plaintext plum pointer
        pointer-events polygon polyline portrait position pow powderblue pre pre-line pre-wrap pretty print
        print-color-adjust progress proportional-nums proximity pt purple px q quotes r rad radial-gradient
        radialgradient ray rcap rch rebeccapurple rect red reduce relative rem repeat repeat-x repeat-y
        repeating-conic-gradient repeating-linear-gradient repeating-radial-gradient resize reverse revert
        revert-layer rex rgb rgba ric ridge right rlh rosybrown rotate rotate3d rotatex rotatey rotatez round row
        row-gap row-resize row-reverse royalblue rp rt rtl ruby rule run-in running rx ry s s-resize saddlebrown safe
        salmon samp sandybrown sans-serif saturate saturation scale scale-down scale3d scalex scaley scalez screen
        script scroll scroll-margin scroll-margin-top scroll-padding scroll-padding-top scroll-snap-align
        scroll-snap-stop scroll-snap-type scrollbar-color scrollbar-gutter scrollbar-width se-resize seagreen search
        seashell section select selecteditem selecteditemtext self-end self-start semi-condensed semi-expanded
        separate sepia serif sesame shape-outside shape-rendering shorter show side sideways sideways-lr sideways-rl
        sienna sign silver sin skew skewx skewy skyblue slashed-zero slateblue slategray slategrey slice slot small
        small-caps small-caption smaller smooth snow soft-light solid source space space-around space-between
        space-evenly span spelling-error springgreen sqrt square src srgb srgb-linear stable stacked-fractions start
        static status-bar steelblue step-end step-start steps sticky stop stop-color stop-opacity stretch strict
        stroke stroke-box stroke-dasharray stroke-dashoffset stroke-linecap stroke-linejoin stroke-miterlimit
        stroke-opacity stroke-width strong style styleset stylistic sub subgrid subpixel-antialiased subtract summary
        sup super svb svg svh svi svmax svmin svw sw-resize swap swash switch symbol symbolic symbols system-ui
        tab-size table table-caption table-cell table-column table-column-group table-footer-group table-header-group
        table-layout table-row table-row-group tabular-nums tan tap-highlight-color tbody td teal template text
        text-align text-align-last text-anchor text-bottom text-decoration text-decoration-color text-decoration-line
        text-decoration-skip-ink text-decoration-style text-decoration-thickness text-emphasis text-fill-color
        text-indent text-justify text-orientation text-overflow text-rendering text-shadow text-size-adjust
        text-stroke text-top text-transform text-underline-offset text-underline-position text-wrap textarea textpath
        tfoot th thead thick thin thistle time title to tomato top touch-action tr track transform transform-box
        transform-origin transform-style translate translate3d translatex translatey translatez transparent triangle
        truetype tspan turn turquoise u ui-monospace ui-rounded ui-sans-serif ui-serif ul ultra-condensed
        ultra-expanded under underline unicase unicode-bidi unicode-range unsafe unset upper-alpha upper-latin
        upper-roman uppercase upright url use use-credentials user-select var vb vector-effect vertical vertical-align
        vertical-lr vertical-rl vertical-text vh vi video view view-box violet visibility visible visiblefill
        visiblepainted visiblestroke visitedtext vmax vmin vw w-resize wait wavy wbr wheat white white-space
        whitesmoke widows width will-change woff2 word-break word-spacing word-wrap wrap wrap-reverse writing-mode x
        x-large x-small xx-large xx-small xxx-large xywh xyz y yellow yellowgreen z-index zoom zoom-in zoom-out
        WORDS;

    /**
     * @var array<string, int>
     */
    private array $known;

    public function __construct()
    {
        $words = preg_split('/\s+/', self::WORDS) ?: [];

        $this->known = array_flip($words);
    }

    /**
     * Whether the word is one of CSS, also behind the prefix of a browser.
     */
    public function holds(string $word): bool
    {
        $plain = strtolower($word);
        $bare = preg_replace('/^-(?:webkit|moz|ms|o)-(.*)$/s', '$1', $plain);

        // The step of a selector such as `:nth-child(n-3)` ends in digits.
        $isStep = in_array(rtrim($plain, '0123456789'), ['n-', '-n-'], true);

        return $isStep || isset($this->known[$plain]) || isset($this->known[$bare]);
    }
}
