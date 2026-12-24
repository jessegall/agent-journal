import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../wayfinder'
import files from './files'
/**
* @see \Domain\JournalLinks\Http\Controllers\JoinJournalController::__invoke
* @route '/journal-links'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/journal-links',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\JournalLinks\Http\Controllers\JoinJournalController::__invoke
* @route '/journal-links'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \Domain\JournalLinks\Http\Controllers\JoinJournalController::__invoke
* @route '/journal-links'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \Domain\JournalLinks\Http\Controllers\PreviewJournalController::__invoke
* @route '/journal-links/preview'
*/
export const preview = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: preview.url(options),
    method: 'post',
})

preview.definition = {
    methods: ["post"],
    url: '/journal-links/preview',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\JournalLinks\Http\Controllers\PreviewJournalController::__invoke
* @route '/journal-links/preview'
*/
preview.url = (options?: RouteQueryOptions) => {
    return preview.definition.url + queryParams(options)
}

/**
* @see \Domain\JournalLinks\Http\Controllers\PreviewJournalController::__invoke
* @route '/journal-links/preview'
*/
preview.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: preview.url(options),
    method: 'post',
})

/**
* @see \Domain\JournalLinks\Http\Controllers\LeaveJournalLinkController::__invoke
* @route '/journal-links/{link}/leave'
*/
export const leave = (args: { link: string | number } | [link: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: leave.url(args, options),
    method: 'post',
})

leave.definition = {
    methods: ["post"],
    url: '/journal-links/{link}/leave',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\JournalLinks\Http\Controllers\LeaveJournalLinkController::__invoke
* @route '/journal-links/{link}/leave'
*/
leave.url = (args: { link: string | number } | [link: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { link: args }
    }

    if (Array.isArray(args)) {
        args = {
            link: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        link: args.link,
    }

    return leave.definition.url
            .replace('{link}', parsedArgs.link.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\JournalLinks\Http\Controllers\LeaveJournalLinkController::__invoke
* @route '/journal-links/{link}/leave'
*/
leave.post = (args: { link: string | number } | [link: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: leave.url(args, options),
    method: 'post',
})

/**
* @see \Domain\JournalLinks\Http\Controllers\ExchangeController::__invoke
* @route '/journal-links/{link}/exchange'
*/
export const exchange = (args: { link: string | number } | [link: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: exchange.url(args, options),
    method: 'post',
})

exchange.definition = {
    methods: ["post"],
    url: '/journal-links/{link}/exchange',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\JournalLinks\Http\Controllers\ExchangeController::__invoke
* @route '/journal-links/{link}/exchange'
*/
exchange.url = (args: { link: string | number } | [link: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { link: args }
    }

    if (Array.isArray(args)) {
        args = {
            link: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        link: args.link,
    }

    return exchange.definition.url
            .replace('{link}', parsedArgs.link.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\JournalLinks\Http\Controllers\ExchangeController::__invoke
* @route '/journal-links/{link}/exchange'
*/
exchange.post = (args: { link: string | number } | [link: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: exchange.url(args, options),
    method: 'post',
})

const journalLinks = {
    store: Object.assign(store, store),
    preview: Object.assign(preview, preview),
    leave: Object.assign(leave, leave),
    exchange: Object.assign(exchange, exchange),
    files: Object.assign(files, files),
}

export default journalLinks