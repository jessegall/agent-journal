import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::shares
* @see app/Http/Controllers/Sharing/SharingPagesController.php:22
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
* @see app/Http/Controllers/Sharing/SharingPagesController.php:22
* @route '/sharing'
*/
shares.url = (options?: RouteQueryOptions) => {
    return shares.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::shares
* @see app/Http/Controllers/Sharing/SharingPagesController.php:22
* @route '/sharing'
*/
shares.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: shares.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::shares
* @see app/Http/Controllers/Sharing/SharingPagesController.php:22
* @route '/sharing'
*/
shares.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: shares.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::shares
* @see app/Http/Controllers/Sharing/SharingPagesController.php:22
* @route '/sharing'
*/
const sharesForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: shares.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::shares
* @see app/Http/Controllers/Sharing/SharingPagesController.php:22
* @route '/sharing'
*/
sharesForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: shares.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::shares
* @see app/Http/Controllers/Sharing/SharingPagesController.php:22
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
* @see app/Http/Controllers/Sharing/SharingPagesController.php:37
* @route '/sharing/shares/{share}'
*/
export const share = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: share.url(args, options),
    method: 'get',
})

share.definition = {
    methods: ["get","head"],
    url: '/sharing/shares/{share}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::share
* @see app/Http/Controllers/Sharing/SharingPagesController.php:37
* @route '/sharing/shares/{share}'
*/
share.url = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return share.definition.url
            .replace('{share}', parsedArgs.share.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::share
* @see app/Http/Controllers/Sharing/SharingPagesController.php:37
* @route '/sharing/shares/{share}'
*/
share.get = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: share.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::share
* @see app/Http/Controllers/Sharing/SharingPagesController.php:37
* @route '/sharing/shares/{share}'
*/
share.head = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: share.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::share
* @see app/Http/Controllers/Sharing/SharingPagesController.php:37
* @route '/sharing/shares/{share}'
*/
const shareForm = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: share.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::share
* @see app/Http/Controllers/Sharing/SharingPagesController.php:37
* @route '/sharing/shares/{share}'
*/
shareForm.get = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: share.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::share
* @see app/Http/Controllers/Sharing/SharingPagesController.php:37
* @route '/sharing/shares/{share}'
*/
shareForm.head = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: share.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

share.form = shareForm

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::shareAudit
* @see app/Http/Controllers/Sharing/SharingPagesController.php:42
* @route '/sharing/shares/{share}/audit'
*/
export const shareAudit = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: shareAudit.url(args, options),
    method: 'get',
})

shareAudit.definition = {
    methods: ["get","head"],
    url: '/sharing/shares/{share}/audit',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::shareAudit
* @see app/Http/Controllers/Sharing/SharingPagesController.php:42
* @route '/sharing/shares/{share}/audit'
*/
shareAudit.url = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return shareAudit.definition.url
            .replace('{share}', parsedArgs.share.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::shareAudit
* @see app/Http/Controllers/Sharing/SharingPagesController.php:42
* @route '/sharing/shares/{share}/audit'
*/
shareAudit.get = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: shareAudit.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::shareAudit
* @see app/Http/Controllers/Sharing/SharingPagesController.php:42
* @route '/sharing/shares/{share}/audit'
*/
shareAudit.head = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: shareAudit.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::shareAudit
* @see app/Http/Controllers/Sharing/SharingPagesController.php:42
* @route '/sharing/shares/{share}/audit'
*/
const shareAuditForm = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: shareAudit.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::shareAudit
* @see app/Http/Controllers/Sharing/SharingPagesController.php:42
* @route '/sharing/shares/{share}/audit'
*/
shareAuditForm.get = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: shareAudit.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::shareAudit
* @see app/Http/Controllers/Sharing/SharingPagesController.php:42
* @route '/sharing/shares/{share}/audit'
*/
shareAuditForm.head = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: shareAudit.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

shareAudit.form = shareAuditForm

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::gateways
* @see app/Http/Controllers/Sharing/SharingPagesController.php:32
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
* @see app/Http/Controllers/Sharing/SharingPagesController.php:32
* @route '/sharing/gateways'
*/
gateways.url = (options?: RouteQueryOptions) => {
    return gateways.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::gateways
* @see app/Http/Controllers/Sharing/SharingPagesController.php:32
* @route '/sharing/gateways'
*/
gateways.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: gateways.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::gateways
* @see app/Http/Controllers/Sharing/SharingPagesController.php:32
* @route '/sharing/gateways'
*/
gateways.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: gateways.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::gateways
* @see app/Http/Controllers/Sharing/SharingPagesController.php:32
* @route '/sharing/gateways'
*/
const gatewaysForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: gateways.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::gateways
* @see app/Http/Controllers/Sharing/SharingPagesController.php:32
* @route '/sharing/gateways'
*/
gatewaysForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: gateways.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::gateways
* @see app/Http/Controllers/Sharing/SharingPagesController.php:32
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
* @see app/Http/Controllers/Sharing/SharingPagesController.php:27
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
* @see app/Http/Controllers/Sharing/SharingPagesController.php:27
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
* @see app/Http/Controllers/Sharing/SharingPagesController.php:27
* @route '/sharing/{reference}'
*/
preview.get = (args: { reference: string | number } | [reference: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: preview.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::preview
* @see app/Http/Controllers/Sharing/SharingPagesController.php:27
* @route '/sharing/{reference}'
*/
preview.head = (args: { reference: string | number } | [reference: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: preview.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::preview
* @see app/Http/Controllers/Sharing/SharingPagesController.php:27
* @route '/sharing/{reference}'
*/
const previewForm = (args: { reference: string | number } | [reference: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: preview.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::preview
* @see app/Http/Controllers/Sharing/SharingPagesController.php:27
* @route '/sharing/{reference}'
*/
previewForm.get = (args: { reference: string | number } | [reference: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: preview.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::preview
* @see app/Http/Controllers/Sharing/SharingPagesController.php:27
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

const SharingPagesController = { shares, share, shareAudit, gateways, preview }

export default SharingPagesController