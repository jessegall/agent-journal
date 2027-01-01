<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

/**
 * What may stay in a still screen; whatever is not named here is left out.
 */
final readonly class ScreenList
{
    public const array HTML_ELEMENTS = [
        'a',
        'abbr',
        'article',
        'aside',
        'b',
        'blockquote',
        'br',
        'button',
        'caption',
        'cite',
        'code',
        'col',
        'colgroup',
        'data',
        'dd',
        'del',
        'details',
        'dfn',
        'div',
        'dl',
        'dt',
        'em',
        'fieldset',
        'figcaption',
        'figure',
        'footer',
        'form',
        'h1',
        'h2',
        'h3',
        'h4',
        'h5',
        'h6',
        'header',
        'hr',
        'i',
        'input',
        'ins',
        'kbd',
        'label',
        'legend',
        'li',
        'main',
        'mark',
        'meter',
        'nav',
        'ol',
        'optgroup',
        'option',
        'output',
        'p',
        'pre',
        'progress',
        'q',
        's',
        'samp',
        'section',
        'select',
        'small',
        'span',
        'strong',
        'sub',
        'summary',
        'sup',
        'table',
        'tbody',
        'td',
        'textarea',
        'tfoot',
        'th',
        'thead',
        'time',
        'tr',
        'u',
        'ul',
        'var',
        'wbr',
    ];

    public const array VOID_ELEMENTS = ['br', 'col', 'hr', 'input', 'wbr'];

    public const array SVG_ELEMENTS = [
        'svg',
        'g',
        'path',
        'rect',
        'circle',
        'ellipse',
        'line',
        'polyline',
        'polygon',
        'text',
        'tspan',
        'title',
        'desc',
        'defs',
        'symbol',
        'use',
        'linearGradient',
        'radialGradient',
        'stop',
        'clipPath',
        'marker',
    ];

    public const array ATTRIBUTES = ['class', 'id', 'title', 'lang', 'dir', 'role', 'hidden', 'style'];

    /**
     * The attribute that names another artifact of the journal.
     */
    public const string ARTIFACT_NAME = 'data-artifact';

    /**
     * The shape of the names of aria and data attributes.
     */
    public const string FREE_ATTRIBUTE = '/^(?:aria|data)-[a-z0-9_-]+$/D';

    public const array HTML_ATTRIBUTES = [
        'button' => ['type', 'value'],
        'col' => ['span'],
        'colgroup' => ['span'],
        'data' => ['value'],
        'del' => ['datetime'],
        'details' => ['open'],
        'input' => [
            'type',
            'value',
            'min',
            'max',
            'step',
            'placeholder',
            'checked',
            'size',
            'multiple',
            'readonly',
            'disabled',
        ],
        'ins' => ['datetime'],
        'label' => ['for'],
        'li' => ['value'],
        'meter' => ['value', 'min', 'max', 'low', 'high', 'optimum'],
        'ol' => ['start', 'reversed'],
        'optgroup' => ['label'],
        'option' => ['value', 'label', 'selected'],
        'output' => ['for'],
        'progress' => ['value', 'max'],
        'select' => ['multiple', 'size', 'disabled'],
        'td' => ['colspan', 'rowspan', 'headers'],
        'textarea' => ['rows', 'cols', 'placeholder', 'readonly'],
        'th' => ['colspan', 'rowspan', 'headers', 'scope'],
        'time' => ['datetime'],
    ];

    /**
     * The attributes of SVG that hold a plain value: a place, a size or a way of drawing.
     */
    public const array SVG_PLAIN_ATTRIBUTES = [
        'x',
        'y',
        'x1',
        'y1',
        'x2',
        'y2',
        'cx',
        'cy',
        'r',
        'rx',
        'ry',
        'fx',
        'fy',
        'fr',
        'd',
        'points',
        'dx',
        'dy',
        'rotate',
        'width',
        'height',
        'viewBox',
        'preserveAspectRatio',
        'pathLength',
        'textLength',
        'lengthAdjust',
        'gradientUnits',
        'spreadMethod',
        'offset',
        'clipPathUnits',
        'markerWidth',
        'markerHeight',
        'markerUnits',
        'refX',
        'refY',
        'orient',
    ];

    /**
     * The attributes of SVG that hold a value of CSS.
     */
    public const array SVG_STYLE_ATTRIBUTES = [
        'transform',
        'gradientTransform',
        'fill',
        'fill-opacity',
        'fill-rule',
        'stroke',
        'stroke-width',
        'stroke-opacity',
        'stroke-linecap',
        'stroke-linejoin',
        'stroke-miterlimit',
        'stroke-dasharray',
        'stroke-dashoffset',
        'opacity',
        'color',
        'paint-order',
        'vector-effect',
        'shape-rendering',
        'overflow',
        'visibility',
        'display',
        'font-family',
        'font-size',
        'font-weight',
        'font-style',
        'font-variant',
        'font-stretch',
        'letter-spacing',
        'word-spacing',
        'text-anchor',
        'text-decoration',
        'dominant-baseline',
        'alignment-baseline',
        'baseline-shift',
        'text-rendering',
        'writing-mode',
        'stop-color',
        'stop-opacity',
        'clip-path',
        'clip-rule',
        'marker',
        'marker-start',
        'marker-mid',
        'marker-end',
    ];

    public const array FIELD_TYPES = [
        'text',
        'search',
        'number',
        'range',
        'checkbox',
        'radio',
        'date',
        'time',
        'month',
        'week',
        'color',
        'email',
        'tel',
        'url',
    ];

    /**
     * The field types that have no words to read only, so they are switched off.
     */
    public const array SWITCHED_OFF_TYPES = ['checkbox', 'radio', 'range', 'color'];

    public const array CSS_RULES = [
        'media',
        'supports',
        'container',
        'layer',
        'keyframes',
        'font-face',
        'starting-style',
    ];

    public const array CSS_FUNCTIONS = [
        'var',
        'env',
        'calc',
        'min',
        'max',
        'clamp',
        'round',
        'mod',
        'rem',
        'abs',
        'sign',
        'sin',
        'cos',
        'tan',
        'asin',
        'acos',
        'atan',
        'atan2',
        'pow',
        'sqrt',
        'hypot',
        'log',
        'exp',
        'rgb',
        'rgba',
        'hsl',
        'hsla',
        'hwb',
        'lab',
        'lch',
        'oklab',
        'oklch',
        'color',
        'color-mix',
        'light-dark',
        'contrast-color',
        'device-cmyk',
        'linear-gradient',
        'radial-gradient',
        'conic-gradient',
        'repeating-linear-gradient',
        'repeating-radial-gradient',
        'repeating-conic-gradient',
        'matrix',
        'matrix3d',
        'translate',
        'translatex',
        'translatey',
        'translatez',
        'translate3d',
        'scale',
        'scalex',
        'scaley',
        'scalez',
        'scale3d',
        'rotate',
        'rotatex',
        'rotatey',
        'rotatez',
        'rotate3d',
        'skew',
        'skewx',
        'skewy',
        'perspective',
        'cubic-bezier',
        'steps',
        'linear',
        'blur',
        'brightness',
        'contrast',
        'drop-shadow',
        'grayscale',
        'hue-rotate',
        'invert',
        'opacity',
        'saturate',
        'sepia',
        'circle',
        'ellipse',
        'inset',
        'polygon',
        'path',
        'rect',
        'xywh',
        'shape',
        'ray',
        'repeat',
        'minmax',
        'fit-content',
        'attr',
        'counter',
        'counters',
        'format',
        'is',
        'where',
        'not',
        'has',
        'nth-child',
        'nth-last-child',
        'nth-of-type',
        'nth-last-of-type',
        'nth-col',
        'nth-last-col',
        'lang',
        'dir',
    ];

    /**
     * The functions that take an address; none of them is on the list above, with or without a prefix.
     */
    public const array CSS_ADDRESS_FUNCTIONS = ['src', 'image', 'image-set', 'cross-fade', 'element', 'paint'];

    /**
     * The properties that run a program, and the one that draws a shape no count sees.
     */
    public const array CSS_PROPERTIES_LEFT_OUT = ['behavior', 'binding', 'd'];

    /**
     * The properties that make a shape draw another one.
     */
    public const array CSS_REPEATING_PROPERTIES = ['marker', 'marker-start', 'marker-mid', 'marker-end', 'clip-path'];

    /**
     * The shape of the names of the attributes that run a script, which only a playing screen keeps.
     */
    public const string EVENT_ATTRIBUTE = '/^on[a-z]+$/D';

    /**
     * The types a script of a playing screen may name beside none: a classic one, never a map, rules or a module.
     */
    public const array SCRIPT_TYPES = ['text/javascript'];

    /**
     * What no script may hold, as it would change where the script ends.
     */
    public const string SCRIPT_BREAKERS = '/<!--|<\/?script/i';

    /**
     * What the address of a link to another screen of the design begins with.
     */
    public const string SCREEN_LINK = 'screen:';

    /**
     * What the address of a link to another artifact begins with.
     */
    public const string ARTIFACT_LINK = 'artifact:';

    public const string FONT_ADDRESS = 'data:font/woff2;base64,';
}
