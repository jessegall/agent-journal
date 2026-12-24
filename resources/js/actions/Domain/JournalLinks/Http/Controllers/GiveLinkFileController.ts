import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\JournalLinks\Http\Controllers\GiveLinkFileController::__invoke
* @route '/journal-links/{link}/files/{file}'
*/
const GiveLinkFileController = (args: { link: string | number, file: string | number } | [link: string | number, file: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: GiveLinkFileController.url(args, options),
    method: 'get',
})

GiveLinkFileController.definition = {
    methods: ["get","head"],
    url: '/journal-links/{link}/files/{file}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\JournalLinks\Http\Controllers\GiveLinkFileController::__invoke
* @route '/journal-links/{link}/files/{file}'
*/
GiveLinkFileController.url = (args: { link: string | number, file: string | number } | [link: string | number, file: string | number ], options?: RouteQueryOptions) => {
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

    return GiveLinkFileController.definition.url
            .replace('{link}', parsedArgs.link.toString())
            .replace('{file}', parsedArgs.file.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\JournalLinks\Http\Controllers\GiveLinkFileController::__invoke
* @route '/journal-links/{link}/files/{file}'
*/
GiveLinkFileController.get = (args: { link: string | number, file: string | number } | [link: string | number, file: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: GiveLinkFileController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\JournalLinks\Http\Controllers\GiveLinkFileController::__invoke
* @route '/journal-links/{link}/files/{file}'
*/
GiveLinkFileController.head = (args: { link: string | number, file: string | number } | [link: string | number, file: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: GiveLinkFileController.url(args, options),
    method: 'head',
})

export default GiveLinkFileController