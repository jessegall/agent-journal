import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::shares
* @see Http/Controllers/Sharing/SharingPagesController.php:27
* @route '/sharing'
*/
export const shares = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: shares.url(options),
    method: 'get',
})

shares.definition = {
    methods: ["get","head"],
    url: '/sharing',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::shares
* @see Http/Controllers/Sharing/SharingPagesController.php:27
* @route '/sharing'
*/
shares.url = (options?: RouteQueryOptions) => {
    return shares.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::shares
* @see Http/Controllers/Sharing/SharingPagesController.php:27
* @route '/sharing'
*/
shares.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: shares.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::shares
* @see Http/Controllers/Sharing/SharingPagesController.php:27
* @route '/sharing'
*/
shares.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: shares.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::shares
* @see Http/Controllers/Sharing/SharingPagesController.php:27
* @route '/sharing'
*/
const sharesForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: shares.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::shares
* @see Http/Controllers/Sharing/SharingPagesController.php:27
* @route '/sharing'
*/
sharesForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: shares.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::shares
* @see Http/Controllers/Sharing/SharingPagesController.php:27
* @route '/sharing'
*/
sharesForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: shares.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

shares.form = sharesForm

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::share
* @see Http/Controllers/Sharing/SharingPagesController.php:42
* @route '/sharing/shares/{share}'
*/
const share935b7ac59cf4d2656d338b1fceff9614 = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: share935b7ac59cf4d2656d338b1fceff9614.url(args, options),
    method: 'get',
})

share935b7ac59cf4d2656d338b1fceff9614.definition = {
    methods: ["get","head"],
    url: '/sharing/shares/{share}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::share
* @see Http/Controllers/Sharing/SharingPagesController.php:42
* @route '/sharing/shares/{share}'
*/
share935b7ac59cf4d2656d338b1fceff9614.url = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { share: args }
    }

    if (Array.isArray(args)) {
        args = {
            share: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        share: args.share,
    }

    return share935b7ac59cf4d2656d338b1fceff9614.definition.url
            .replace('{share}', parsedArgs.share.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::share
* @see Http/Controllers/Sharing/SharingPagesController.php:42
* @route '/sharing/shares/{share}'
*/
share935b7ac59cf4d2656d338b1fceff9614.get = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: share935b7ac59cf4d2656d338b1fceff9614.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::share
* @see Http/Controllers/Sharing/SharingPagesController.php:42
* @route '/sharing/shares/{share}'
*/
share935b7ac59cf4d2656d338b1fceff9614.head = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: share935b7ac59cf4d2656d338b1fceff9614.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::share
* @see Http/Controllers/Sharing/SharingPagesController.php:42
* @route '/sharing/shares/{share}'
*/
const share935b7ac59cf4d2656d338b1fceff9614Form = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: share935b7ac59cf4d2656d338b1fceff9614.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::share
* @see Http/Controllers/Sharing/SharingPagesController.php:42
* @route '/sharing/shares/{share}'
*/
share935b7ac59cf4d2656d338b1fceff9614Form.get = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: share935b7ac59cf4d2656d338b1fceff9614.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::share
* @see Http/Controllers/Sharing/SharingPagesController.php:42
* @route '/sharing/shares/{share}'
*/
share935b7ac59cf4d2656d338b1fceff9614Form.head = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: share935b7ac59cf4d2656d338b1fceff9614.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

share935b7ac59cf4d2656d338b1fceff9614.form = share935b7ac59cf4d2656d338b1fceff9614Form
/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::share
* @see Http/Controllers/Sharing/SharingPagesController.php:42
* @route '/sharing/shares/{share}/{tab}'
*/
const share47c8e3ddc2b7812d2ee9806fc1d407de = (args: { share: string | number, tab: string | number } | [share: string | number, tab: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: share47c8e3ddc2b7812d2ee9806fc1d407de.url(args, options),
    method: 'get',
})

share47c8e3ddc2b7812d2ee9806fc1d407de.definition = {
    methods: ["get","head"],
    url: '/sharing/shares/{share}/{tab}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::share
* @see Http/Controllers/Sharing/SharingPagesController.php:42
* @route '/sharing/shares/{share}/{tab}'
*/
share47c8e3ddc2b7812d2ee9806fc1d407de.url = (args: { share: string | number, tab: string | number } | [share: string | number, tab: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            share: args[0],
            tab: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        share: args.share,
        tab: args.tab,
    }

    return share47c8e3ddc2b7812d2ee9806fc1d407de.definition.url
            .replace('{share}', parsedArgs.share.toString())
            .replace('{tab}', parsedArgs.tab.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::share
* @see Http/Controllers/Sharing/SharingPagesController.php:42
* @route '/sharing/shares/{share}/{tab}'
*/
share47c8e3ddc2b7812d2ee9806fc1d407de.get = (args: { share: string | number, tab: string | number } | [share: string | number, tab: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: share47c8e3ddc2b7812d2ee9806fc1d407de.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::share
* @see Http/Controllers/Sharing/SharingPagesController.php:42
* @route '/sharing/shares/{share}/{tab}'
*/
share47c8e3ddc2b7812d2ee9806fc1d407de.head = (args: { share: string | number, tab: string | number } | [share: string | number, tab: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: share47c8e3ddc2b7812d2ee9806fc1d407de.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::share
* @see Http/Controllers/Sharing/SharingPagesController.php:42
* @route '/sharing/shares/{share}/{tab}'
*/
const share47c8e3ddc2b7812d2ee9806fc1d407deForm = (args: { share: string | number, tab: string | number } | [share: string | number, tab: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: share47c8e3ddc2b7812d2ee9806fc1d407de.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::share
* @see Http/Controllers/Sharing/SharingPagesController.php:42
* @route '/sharing/shares/{share}/{tab}'
*/
share47c8e3ddc2b7812d2ee9806fc1d407deForm.get = (args: { share: string | number, tab: string | number } | [share: string | number, tab: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: share47c8e3ddc2b7812d2ee9806fc1d407de.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::share
* @see Http/Controllers/Sharing/SharingPagesController.php:42
* @route '/sharing/shares/{share}/{tab}'
*/
share47c8e3ddc2b7812d2ee9806fc1d407deForm.head = (args: { share: string | number, tab: string | number } | [share: string | number, tab: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: share47c8e3ddc2b7812d2ee9806fc1d407de.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

share47c8e3ddc2b7812d2ee9806fc1d407de.form = share47c8e3ddc2b7812d2ee9806fc1d407deForm

/**
* Multiple routes resolve to \App\Http\Controllers\Sharing\SharingPagesController::share, so this export is a
* dictionary keyed by URI rather than a callable, with the verbs prefixed where two routes share a URI.
* Call a specific route with `share['<key>'](...)`, or import the route by name from your
* generated `routes/` directory.
*/
export const share = {
    '/sharing/shares/{share}': share935b7ac59cf4d2656d338b1fceff9614,
    '/sharing/shares/{share}/{tab}': share47c8e3ddc2b7812d2ee9806fc1d407de,
}

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::gateways
* @see Http/Controllers/Sharing/SharingPagesController.php:37
* @route '/sharing/gateways'
*/
export const gateways = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: gateways.url(options),
    method: 'get',
})

gateways.definition = {
    methods: ["get","head"],
    url: '/sharing/gateways',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::gateways
* @see Http/Controllers/Sharing/SharingPagesController.php:37
* @route '/sharing/gateways'
*/
gateways.url = (options?: RouteQueryOptions) => {
    return gateways.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::gateways
* @see Http/Controllers/Sharing/SharingPagesController.php:37
* @route '/sharing/gateways'
*/
gateways.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: gateways.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::gateways
* @see Http/Controllers/Sharing/SharingPagesController.php:37
* @route '/sharing/gateways'
*/
gateways.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: gateways.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::gateways
* @see Http/Controllers/Sharing/SharingPagesController.php:37
* @route '/sharing/gateways'
*/
const gatewaysForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: gateways.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::gateways
* @see Http/Controllers/Sharing/SharingPagesController.php:37
* @route '/sharing/gateways'
*/
gatewaysForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: gateways.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::gateways
* @see Http/Controllers/Sharing/SharingPagesController.php:37
* @route '/sharing/gateways'
*/
gatewaysForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: gateways.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

gateways.form = gatewaysForm

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::preview
* @see Http/Controllers/Sharing/SharingPagesController.php:32
* @route '/sharing/{reference}'
*/
export const preview = (args: { reference: string | number } | [reference: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: preview.url(args, options),
    method: 'get',
})

preview.definition = {
    methods: ["get","head"],
    url: '/sharing/{reference}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::preview
* @see Http/Controllers/Sharing/SharingPagesController.php:32
* @route '/sharing/{reference}'
*/
preview.url = (args: { reference: string | number } | [reference: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { reference: args }
    }

    if (Array.isArray(args)) {
        args = {
            reference: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        reference: args.reference,
    }

    return preview.definition.url
            .replace('{reference}', parsedArgs.reference.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::preview
* @see Http/Controllers/Sharing/SharingPagesController.php:32
* @route '/sharing/{reference}'
*/
preview.get = (args: { reference: string | number } | [reference: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: preview.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::preview
* @see Http/Controllers/Sharing/SharingPagesController.php:32
* @route '/sharing/{reference}'
*/
preview.head = (args: { reference: string | number } | [reference: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: preview.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::preview
* @see Http/Controllers/Sharing/SharingPagesController.php:32
* @route '/sharing/{reference}'
*/
const previewForm = (args: { reference: string | number } | [reference: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: preview.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::preview
* @see Http/Controllers/Sharing/SharingPagesController.php:32
* @route '/sharing/{reference}'
*/
previewForm.get = (args: { reference: string | number } | [reference: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: preview.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::preview
* @see Http/Controllers/Sharing/SharingPagesController.php:32
* @route '/sharing/{reference}'
*/
previewForm.head = (args: { reference: string | number } | [reference: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: preview.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

preview.form = previewForm

const SharingPagesController = { shares, share, gateways, preview }

export default SharingPagesController