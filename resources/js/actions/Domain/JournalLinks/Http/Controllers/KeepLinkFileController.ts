import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\JournalLinks\Http\Controllers\KeepLinkFileController::__invoke
* @route '/journal-links/{link}/files'
*/
const KeepLinkFileController = (args: { link: string | number } | [link: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: KeepLinkFileController.url(args, options),
    method: 'post',
})

KeepLinkFileController.definition = {
    methods: ["post"],
    url: '/journal-links/{link}/files',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\JournalLinks\Http\Controllers\KeepLinkFileController::__invoke
* @route '/journal-links/{link}/files'
*/
KeepLinkFileController.url = (args: { link: string | number } | [link: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return KeepLinkFileController.definition.url
            .replace('{link}', parsedArgs.link.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\JournalLinks\Http\Controllers\KeepLinkFileController::__invoke
* @route '/journal-links/{link}/files'
*/
KeepLinkFileController.post = (args: { link: string | number } | [link: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: KeepLinkFileController.url(args, options),
    method: 'post',
})

export default KeepLinkFileController