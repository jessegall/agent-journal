import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \Domain\JournalLinks\Http\Controllers\KeepLinkFileController::__invoke
* @route '/journal-links/{link}/files'
*/
export const store = (args: { link: string | number } | [link: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/journal-links/{link}/files',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\JournalLinks\Http\Controllers\KeepLinkFileController::__invoke
* @route '/journal-links/{link}/files'
*/
store.url = (args: { link: string | number } | [link: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return store.definition.url
            .replace('{link}', parsedArgs.link.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\JournalLinks\Http\Controllers\KeepLinkFileController::__invoke
* @route '/journal-links/{link}/files'
*/
store.post = (args: { link: string | number } | [link: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

/**
* @see \Domain\JournalLinks\Http\Controllers\GiveLinkFileController::__invoke
* @route '/journal-links/{link}/files/{file}'
*/
export const show = (args: { link: string | number, file: string | number } | [link: string | number, file: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/journal-links/{link}/files/{file}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\JournalLinks\Http\Controllers\GiveLinkFileController::__invoke
* @route '/journal-links/{link}/files/{file}'
*/
show.url = (args: { link: string | number, file: string | number } | [link: string | number, file: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            link: args[0],
            file: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        link: args.link,
        file: args.file,
    }

    return show.definition.url
            .replace('{link}', parsedArgs.link.toString())
            .replace('{file}', parsedArgs.file.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\JournalLinks\Http\Controllers\GiveLinkFileController::__invoke
* @route '/journal-links/{link}/files/{file}'
*/
show.get = (args: { link: string | number, file: string | number } | [link: string | number, file: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\JournalLinks\Http\Controllers\GiveLinkFileController::__invoke
* @route '/journal-links/{link}/files/{file}'
*/
show.head = (args: { link: string | number, file: string | number } | [link: string | number, file: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

const files = {
    store: Object.assign(store, store),
    show: Object.assign(show, show),
}

export default files