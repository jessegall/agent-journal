import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../wayfinder'
import door from './door'
/**
* @see \Domain\Demos\Http\Controllers\WakeDemoController::__invoke
* @route '/demos/{slug}/wake'
*/
export const wake = (args: { slug: string | number } | [slug: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: wake.url(args, options),
    method: 'post',
})

wake.definition = {
    methods: ["post"],
    url: '/demos/{slug}/wake',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Demos\Http\Controllers\WakeDemoController::__invoke
* @route '/demos/{slug}/wake'
*/
wake.url = (args: { slug: string | number } | [slug: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { slug: args }
    }

    if (Array.isArray(args)) {
        args = {
            slug: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        slug: args.slug,
    }

    return wake.definition.url
            .replace('{slug}', parsedArgs.slug.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Demos\Http\Controllers\WakeDemoController::__invoke
* @route '/demos/{slug}/wake'
*/
wake.post = (args: { slug: string | number } | [slug: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: wake.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Demos\Http\Controllers\StartDemoController::__invoke
* @route '/demos/{slug}/start'
*/
export const start = (args: { slug: string | number } | [slug: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: start.url(args, options),
    method: 'post',
})

start.definition = {
    methods: ["post"],
    url: '/demos/{slug}/start',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Demos\Http\Controllers\StartDemoController::__invoke
* @route '/demos/{slug}/start'
*/
start.url = (args: { slug: string | number } | [slug: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { slug: args }
    }

    if (Array.isArray(args)) {
        args = {
            slug: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        slug: args.slug,
    }

    return start.definition.url
            .replace('{slug}', parsedArgs.slug.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Demos\Http\Controllers\StartDemoController::__invoke
* @route '/demos/{slug}/start'
*/
start.post = (args: { slug: string | number } | [slug: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: start.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Demos\Http\Controllers\AskDemoTicketController::__invoke
* @route '/demos/{slug}/ticket'
*/
export const ticket = (args: { slug: string | number } | [slug: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ticket.url(args, options),
    method: 'post',
})

ticket.definition = {
    methods: ["post"],
    url: '/demos/{slug}/ticket',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Demos\Http\Controllers\AskDemoTicketController::__invoke
* @route '/demos/{slug}/ticket'
*/
ticket.url = (args: { slug: string | number } | [slug: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { slug: args }
    }

    if (Array.isArray(args)) {
        args = {
            slug: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        slug: args.slug,
    }

    return ticket.definition.url
            .replace('{slug}', parsedArgs.slug.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Demos\Http\Controllers\AskDemoTicketController::__invoke
* @route '/demos/{slug}/ticket'
*/
ticket.post = (args: { slug: string | number } | [slug: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ticket.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Demos\Http\Controllers\StopDemoController::__invoke
* @route '/demos/{slug}/stop'
*/
export const stop = (args: { slug: string | number } | [slug: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: stop.url(args, options),
    method: 'post',
})

stop.definition = {
    methods: ["post"],
    url: '/demos/{slug}/stop',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Demos\Http\Controllers\StopDemoController::__invoke
* @route '/demos/{slug}/stop'
*/
stop.url = (args: { slug: string | number } | [slug: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { slug: args }
    }

    if (Array.isArray(args)) {
        args = {
            slug: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        slug: args.slug,
    }

    return stop.definition.url
            .replace('{slug}', parsedArgs.slug.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Demos\Http\Controllers\StopDemoController::__invoke
* @route '/demos/{slug}/stop'
*/
stop.post = (args: { slug: string | number } | [slug: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: stop.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Demos\Http\Controllers\DeleteDemoController::__invoke
* @route '/demos/{slug}'
*/
export const deleteMethod = (args: { slug: string | number } | [slug: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: deleteMethod.url(args, options),
    method: 'delete',
})

deleteMethod.definition = {
    methods: ["delete"],
    url: '/demos/{slug}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \Domain\Demos\Http\Controllers\DeleteDemoController::__invoke
* @route '/demos/{slug}'
*/
deleteMethod.url = (args: { slug: string | number } | [slug: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { slug: args }
    }

    if (Array.isArray(args)) {
        args = {
            slug: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        slug: args.slug,
    }

    return deleteMethod.definition.url
            .replace('{slug}', parsedArgs.slug.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Demos\Http\Controllers\DeleteDemoController::__invoke
* @route '/demos/{slug}'
*/
deleteMethod.delete = (args: { slug: string | number } | [slug: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: deleteMethod.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/demos/{slug}/open'
*/
export const open = (args: { slug: string | number } | [slug: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: open.url(args, options),
    method: 'get',
})

open.definition = {
    methods: ["get","head"],
    url: '/demos/{slug}/open',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/demos/{slug}/open'
*/
open.url = (args: { slug: string | number } | [slug: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { slug: args }
    }

    if (Array.isArray(args)) {
        args = {
            slug: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        slug: args.slug,
    }

    return open.definition.url
            .replace('{slug}', parsedArgs.slug.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/demos/{slug}/open'
*/
open.get = (args: { slug: string | number } | [slug: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: open.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/demos/{slug}/open'
*/
open.head = (args: { slug: string | number } | [slug: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: open.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/demos/{slug}'
*/
export const show = (args: { slug: string | number } | [slug: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/demos/{slug}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/demos/{slug}'
*/
show.url = (args: { slug: string | number } | [slug: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { slug: args }
    }

    if (Array.isArray(args)) {
        args = {
            slug: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        slug: args.slug,
    }

    return show.definition.url
            .replace('{slug}', parsedArgs.slug.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/demos/{slug}'
*/
show.get = (args: { slug: string | number } | [slug: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @route '/demos/{slug}'
*/
show.head = (args: { slug: string | number } | [slug: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

const demos = {
    door: Object.assign(door, door),
    wake: Object.assign(wake, wake),
    start: Object.assign(start, start),
    ticket: Object.assign(ticket, ticket),
    stop: Object.assign(stop, stop),
    delete: Object.assign(deleteMethod, deleteMethod),
    open: Object.assign(open, open),
    show: Object.assign(show, show),
}

export default demos