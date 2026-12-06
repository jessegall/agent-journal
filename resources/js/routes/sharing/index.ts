import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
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
* @see \App\Http\Controllers\Sharing\SharingPagesController::sharePreview
* @see app/Http/Controllers/Sharing/SharingPagesController.php:27
* @route '/sharing/{reference}'
*/
export const sharePreview = (args: { reference: string | number } | [reference: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: sharePreview.url(args, options),
    method: 'get',
})

sharePreview.definition = {
    methods: ["get","head"],
    url: '/sharing/{reference}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::sharePreview
* @see app/Http/Controllers/Sharing/SharingPagesController.php:27
* @route '/sharing/{reference}'
*/
sharePreview.url = (args: { reference: string | number } | [reference: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return sharePreview.definition.url
            .replace('{reference}', parsedArgs.reference.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::sharePreview
* @see app/Http/Controllers/Sharing/SharingPagesController.php:27
* @route '/sharing/{reference}'
*/
sharePreview.get = (args: { reference: string | number } | [reference: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: sharePreview.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::sharePreview
* @see app/Http/Controllers/Sharing/SharingPagesController.php:27
* @route '/sharing/{reference}'
*/
sharePreview.head = (args: { reference: string | number } | [reference: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: sharePreview.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::sharePreview
* @see app/Http/Controllers/Sharing/SharingPagesController.php:27
* @route '/sharing/{reference}'
*/
const sharePreviewForm = (args: { reference: string | number } | [reference: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: sharePreview.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::sharePreview
* @see app/Http/Controllers/Sharing/SharingPagesController.php:27
* @route '/sharing/{reference}'
*/
sharePreviewForm.get = (args: { reference: string | number } | [reference: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: sharePreview.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Sharing\SharingPagesController::sharePreview
* @see app/Http/Controllers/Sharing/SharingPagesController.php:27
* @route '/sharing/{reference}'
*/
sharePreviewForm.head = (args: { reference: string | number } | [reference: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: sharePreview.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

sharePreview.form = sharePreviewForm

/**
* @see \App\Http\Controllers\Sharing\RevealShareLinkController::__invoke
* @see app/Http/Controllers/Sharing/RevealShareLinkController.php:22
* @route '/sharing/shares/{share}/link'
*/
export const revealShareLink = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: revealShareLink.url(args, options),
    method: 'post',
})

revealShareLink.definition = {
    methods: ["post"],
    url: '/sharing/shares/{share}/link',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Sharing\RevealShareLinkController::__invoke
* @see app/Http/Controllers/Sharing/RevealShareLinkController.php:22
* @route '/sharing/shares/{share}/link'
*/
revealShareLink.url = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return revealShareLink.definition.url
            .replace('{share}', parsedArgs.share.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Sharing\RevealShareLinkController::__invoke
* @see app/Http/Controllers/Sharing/RevealShareLinkController.php:22
* @route '/sharing/shares/{share}/link'
*/
revealShareLink.post = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: revealShareLink.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Sharing\RevealShareLinkController::__invoke
* @see app/Http/Controllers/Sharing/RevealShareLinkController.php:22
* @route '/sharing/shares/{share}/link'
*/
const revealShareLinkForm = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: revealShareLink.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Sharing\RevealShareLinkController::__invoke
* @see app/Http/Controllers/Sharing/RevealShareLinkController.php:22
* @route '/sharing/shares/{share}/link'
*/
revealShareLinkForm.post = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: revealShareLink.url(args, options),
    method: 'post',
})

revealShareLink.form = revealShareLinkForm

/**
* @see \App\Http\Controllers\Sharing\RetryShareController::__invoke
* @see app/Http/Controllers/Sharing/RetryShareController.php:20
* @route '/sharing/shares/{share}/retry'
*/
export const retryShare = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: retryShare.url(args, options),
    method: 'post',
})

retryShare.definition = {
    methods: ["post"],
    url: '/sharing/shares/{share}/retry',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Sharing\RetryShareController::__invoke
* @see app/Http/Controllers/Sharing/RetryShareController.php:20
* @route '/sharing/shares/{share}/retry'
*/
retryShare.url = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return retryShare.definition.url
            .replace('{share}', parsedArgs.share.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Sharing\RetryShareController::__invoke
* @see app/Http/Controllers/Sharing/RetryShareController.php:20
* @route '/sharing/shares/{share}/retry'
*/
retryShare.post = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: retryShare.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Sharing\RetryShareController::__invoke
* @see app/Http/Controllers/Sharing/RetryShareController.php:20
* @route '/sharing/shares/{share}/retry'
*/
const retryShareForm = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: retryShare.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Sharing\RetryShareController::__invoke
* @see app/Http/Controllers/Sharing/RetryShareController.php:20
* @route '/sharing/shares/{share}/retry'
*/
retryShareForm.post = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: retryShare.url(args, options),
    method: 'post',
})

retryShare.form = retryShareForm

/**
* @see \App\Http\Controllers\Sharing\RevokeShareController::__invoke
* @see app/Http/Controllers/Sharing/RevokeShareController.php:20
* @route '/sharing/shares/{share}'
*/
export const revokeShare = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: revokeShare.url(args, options),
    method: 'delete',
})

revokeShare.definition = {
    methods: ["delete"],
    url: '/sharing/shares/{share}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Sharing\RevokeShareController::__invoke
* @see app/Http/Controllers/Sharing/RevokeShareController.php:20
* @route '/sharing/shares/{share}'
*/
revokeShare.url = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return revokeShare.definition.url
            .replace('{share}', parsedArgs.share.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Sharing\RevokeShareController::__invoke
* @see app/Http/Controllers/Sharing/RevokeShareController.php:20
* @route '/sharing/shares/{share}'
*/
revokeShare.delete = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: revokeShare.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Sharing\RevokeShareController::__invoke
* @see app/Http/Controllers/Sharing/RevokeShareController.php:20
* @route '/sharing/shares/{share}'
*/
const revokeShareForm = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: revokeShare.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Sharing\RevokeShareController::__invoke
* @see app/Http/Controllers/Sharing/RevokeShareController.php:20
* @route '/sharing/shares/{share}'
*/
revokeShareForm.delete = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: revokeShare.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

revokeShare.form = revokeShareForm

/**
* @see \App\Http\Controllers\Sharing\ConfigureShareGatewayController::__invoke
* @see app/Http/Controllers/Sharing/ConfigureShareGatewayController.php:22
* @route '/sharing/gateways'
*/
export const configureShareGateway = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: configureShareGateway.url(options),
    method: 'post',
})

configureShareGateway.definition = {
    methods: ["post"],
    url: '/sharing/gateways',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Sharing\ConfigureShareGatewayController::__invoke
* @see app/Http/Controllers/Sharing/ConfigureShareGatewayController.php:22
* @route '/sharing/gateways'
*/
configureShareGateway.url = (options?: RouteQueryOptions) => {
    return configureShareGateway.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Sharing\ConfigureShareGatewayController::__invoke
* @see app/Http/Controllers/Sharing/ConfigureShareGatewayController.php:22
* @route '/sharing/gateways'
*/
configureShareGateway.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: configureShareGateway.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Sharing\ConfigureShareGatewayController::__invoke
* @see app/Http/Controllers/Sharing/ConfigureShareGatewayController.php:22
* @route '/sharing/gateways'
*/
const configureShareGatewayForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: configureShareGateway.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Sharing\ConfigureShareGatewayController::__invoke
* @see app/Http/Controllers/Sharing/ConfigureShareGatewayController.php:22
* @route '/sharing/gateways'
*/
configureShareGatewayForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: configureShareGateway.url(options),
    method: 'post',
})

configureShareGateway.form = configureShareGatewayForm

/**
* @see \App\Http\Controllers\Sharing\MakeShareGatewayDefaultController::__invoke
* @see app/Http/Controllers/Sharing/MakeShareGatewayDefaultController.php:20
* @route '/sharing/gateways/{configuration}/default'
*/
export const makeShareGatewayDefault = (args: { configuration: string | number } | [configuration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: makeShareGatewayDefault.url(args, options),
    method: 'post',
})

makeShareGatewayDefault.definition = {
    methods: ["post"],
    url: '/sharing/gateways/{configuration}/default',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Sharing\MakeShareGatewayDefaultController::__invoke
* @see app/Http/Controllers/Sharing/MakeShareGatewayDefaultController.php:20
* @route '/sharing/gateways/{configuration}/default'
*/
makeShareGatewayDefault.url = (args: { configuration: string | number } | [configuration: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { configuration: args }
    }

    if (Array.isArray(args)) {
        args = {
            configuration: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        configuration: args.configuration,
    }

    return makeShareGatewayDefault.definition.url
            .replace('{configuration}', parsedArgs.configuration.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Sharing\MakeShareGatewayDefaultController::__invoke
* @see app/Http/Controllers/Sharing/MakeShareGatewayDefaultController.php:20
* @route '/sharing/gateways/{configuration}/default'
*/
makeShareGatewayDefault.post = (args: { configuration: string | number } | [configuration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: makeShareGatewayDefault.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Sharing\MakeShareGatewayDefaultController::__invoke
* @see app/Http/Controllers/Sharing/MakeShareGatewayDefaultController.php:20
* @route '/sharing/gateways/{configuration}/default'
*/
const makeShareGatewayDefaultForm = (args: { configuration: string | number } | [configuration: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: makeShareGatewayDefault.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Sharing\MakeShareGatewayDefaultController::__invoke
* @see app/Http/Controllers/Sharing/MakeShareGatewayDefaultController.php:20
* @route '/sharing/gateways/{configuration}/default'
*/
makeShareGatewayDefaultForm.post = (args: { configuration: string | number } | [configuration: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: makeShareGatewayDefault.url(args, options),
    method: 'post',
})

makeShareGatewayDefault.form = makeShareGatewayDefaultForm

/**
* @see \App\Http\Controllers\Sharing\DisableShareGatewayController::__invoke
* @see app/Http/Controllers/Sharing/DisableShareGatewayController.php:21
* @route '/sharing/gateways/{configuration}'
*/
export const disableShareGateway = (args: { configuration: string | number } | [configuration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: disableShareGateway.url(args, options),
    method: 'delete',
})

disableShareGateway.definition = {
    methods: ["delete"],
    url: '/sharing/gateways/{configuration}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Sharing\DisableShareGatewayController::__invoke
* @see app/Http/Controllers/Sharing/DisableShareGatewayController.php:21
* @route '/sharing/gateways/{configuration}'
*/
disableShareGateway.url = (args: { configuration: string | number } | [configuration: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { configuration: args }
    }

    if (Array.isArray(args)) {
        args = {
            configuration: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        configuration: args.configuration,
    }

    return disableShareGateway.definition.url
            .replace('{configuration}', parsedArgs.configuration.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Sharing\DisableShareGatewayController::__invoke
* @see app/Http/Controllers/Sharing/DisableShareGatewayController.php:21
* @route '/sharing/gateways/{configuration}'
*/
disableShareGateway.delete = (args: { configuration: string | number } | [configuration: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: disableShareGateway.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Sharing\DisableShareGatewayController::__invoke
* @see app/Http/Controllers/Sharing/DisableShareGatewayController.php:21
* @route '/sharing/gateways/{configuration}'
*/
const disableShareGatewayForm = (args: { configuration: string | number } | [configuration: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: disableShareGateway.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Sharing\DisableShareGatewayController::__invoke
* @see app/Http/Controllers/Sharing/DisableShareGatewayController.php:21
* @route '/sharing/gateways/{configuration}'
*/
disableShareGatewayForm.delete = (args: { configuration: string | number } | [configuration: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: disableShareGateway.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

disableShareGateway.form = disableShareGatewayForm

/**
* @see \App\Http\Controllers\Sharing\SharePreviewController::__invoke
* @see app/Http/Controllers/Sharing/SharePreviewController.php:21
* @route '/sharing/{reference}/previews'
*/
export const saveSharePreview = (args: { reference: string | number } | [reference: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveSharePreview.url(args, options),
    method: 'post',
})

saveSharePreview.definition = {
    methods: ["post"],
    url: '/sharing/{reference}/previews',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Sharing\SharePreviewController::__invoke
* @see app/Http/Controllers/Sharing/SharePreviewController.php:21
* @route '/sharing/{reference}/previews'
*/
saveSharePreview.url = (args: { reference: string | number } | [reference: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return saveSharePreview.definition.url
            .replace('{reference}', parsedArgs.reference.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Sharing\SharePreviewController::__invoke
* @see app/Http/Controllers/Sharing/SharePreviewController.php:21
* @route '/sharing/{reference}/previews'
*/
saveSharePreview.post = (args: { reference: string | number } | [reference: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: saveSharePreview.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Sharing\SharePreviewController::__invoke
* @see app/Http/Controllers/Sharing/SharePreviewController.php:21
* @route '/sharing/{reference}/previews'
*/
const saveSharePreviewForm = (args: { reference: string | number } | [reference: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveSharePreview.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Sharing\SharePreviewController::__invoke
* @see app/Http/Controllers/Sharing/SharePreviewController.php:21
* @route '/sharing/{reference}/previews'
*/
saveSharePreviewForm.post = (args: { reference: string | number } | [reference: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: saveSharePreview.url(args, options),
    method: 'post',
})

saveSharePreview.form = saveSharePreviewForm

/**
* @see \App\Http\Controllers\Sharing\CreateShareController::__invoke
* @see app/Http/Controllers/Sharing/CreateShareController.php:19
* @route '/sharing/{reference}/shares'
*/
export const createShare = (args: { reference: string | number } | [reference: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: createShare.url(args, options),
    method: 'post',
})

createShare.definition = {
    methods: ["post"],
    url: '/sharing/{reference}/shares',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Sharing\CreateShareController::__invoke
* @see app/Http/Controllers/Sharing/CreateShareController.php:19
* @route '/sharing/{reference}/shares'
*/
createShare.url = (args: { reference: string | number } | [reference: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return createShare.definition.url
            .replace('{reference}', parsedArgs.reference.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Sharing\CreateShareController::__invoke
* @see app/Http/Controllers/Sharing/CreateShareController.php:19
* @route '/sharing/{reference}/shares'
*/
createShare.post = (args: { reference: string | number } | [reference: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: createShare.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Sharing\CreateShareController::__invoke
* @see app/Http/Controllers/Sharing/CreateShareController.php:19
* @route '/sharing/{reference}/shares'
*/
const createShareForm = (args: { reference: string | number } | [reference: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: createShare.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Sharing\CreateShareController::__invoke
* @see app/Http/Controllers/Sharing/CreateShareController.php:19
* @route '/sharing/{reference}/shares'
*/
createShareForm.post = (args: { reference: string | number } | [reference: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: createShare.url(args, options),
    method: 'post',
})

createShare.form = createShareForm

/**
* @see \App\Http\Controllers\Sharing\ApproveShareRequestController::__invoke
* @see app/Http/Controllers/Sharing/ApproveShareRequestController.php:19
* @route '/sharing/shares/{share}/approval'
*/
export const approveShareRequest = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: approveShareRequest.url(args, options),
    method: 'post',
})

approveShareRequest.definition = {
    methods: ["post"],
    url: '/sharing/shares/{share}/approval',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Sharing\ApproveShareRequestController::__invoke
* @see app/Http/Controllers/Sharing/ApproveShareRequestController.php:19
* @route '/sharing/shares/{share}/approval'
*/
approveShareRequest.url = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return approveShareRequest.definition.url
            .replace('{share}', parsedArgs.share.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Sharing\ApproveShareRequestController::__invoke
* @see app/Http/Controllers/Sharing/ApproveShareRequestController.php:19
* @route '/sharing/shares/{share}/approval'
*/
approveShareRequest.post = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: approveShareRequest.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Sharing\ApproveShareRequestController::__invoke
* @see app/Http/Controllers/Sharing/ApproveShareRequestController.php:19
* @route '/sharing/shares/{share}/approval'
*/
const approveShareRequestForm = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: approveShareRequest.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Sharing\ApproveShareRequestController::__invoke
* @see app/Http/Controllers/Sharing/ApproveShareRequestController.php:19
* @route '/sharing/shares/{share}/approval'
*/
approveShareRequestForm.post = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: approveShareRequest.url(args, options),
    method: 'post',
})

approveShareRequest.form = approveShareRequestForm

/**
* @see \App\Http\Controllers\Sharing\RefreshShareScopeController::__invoke
* @see app/Http/Controllers/Sharing/RefreshShareScopeController.php:19
* @route '/sharing/shares/{share}/scope'
*/
export const refreshShareScope = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: refreshShareScope.url(args, options),
    method: 'post',
})

refreshShareScope.definition = {
    methods: ["post"],
    url: '/sharing/shares/{share}/scope',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Sharing\RefreshShareScopeController::__invoke
* @see app/Http/Controllers/Sharing/RefreshShareScopeController.php:19
* @route '/sharing/shares/{share}/scope'
*/
refreshShareScope.url = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return refreshShareScope.definition.url
            .replace('{share}', parsedArgs.share.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Sharing\RefreshShareScopeController::__invoke
* @see app/Http/Controllers/Sharing/RefreshShareScopeController.php:19
* @route '/sharing/shares/{share}/scope'
*/
refreshShareScope.post = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: refreshShareScope.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Sharing\RefreshShareScopeController::__invoke
* @see app/Http/Controllers/Sharing/RefreshShareScopeController.php:19
* @route '/sharing/shares/{share}/scope'
*/
const refreshShareScopeForm = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: refreshShareScope.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Sharing\RefreshShareScopeController::__invoke
* @see app/Http/Controllers/Sharing/RefreshShareScopeController.php:19
* @route '/sharing/shares/{share}/scope'
*/
refreshShareScopeForm.post = (args: { share: string | number } | [share: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: refreshShareScope.url(args, options),
    method: 'post',
})

refreshShareScope.form = refreshShareScopeForm

const sharing = {
    shares: Object.assign(shares, shares),
    share: Object.assign(share, share),
    shareAudit: Object.assign(shareAudit, shareAudit),
    gateways: Object.assign(gateways, gateways),
    sharePreview: Object.assign(sharePreview, sharePreview),
    revealShareLink: Object.assign(revealShareLink, revealShareLink),
    retryShare: Object.assign(retryShare, retryShare),
    revokeShare: Object.assign(revokeShare, revokeShare),
    configureShareGateway: Object.assign(configureShareGateway, configureShareGateway),
    makeShareGatewayDefault: Object.assign(makeShareGatewayDefault, makeShareGatewayDefault),
    disableShareGateway: Object.assign(disableShareGateway, disableShareGateway),
    saveSharePreview: Object.assign(saveSharePreview, saveSharePreview),
    createShare: Object.assign(createShare, createShare),
    approveShareRequest: Object.assign(approveShareRequest, approveShareRequest),
    refreshShareScope: Object.assign(refreshShareScope, refreshShareScope),
}

export default sharing