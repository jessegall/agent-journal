import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Projects\Http\Controllers\EndFolderWorkController::__invoke
* @route '/folder-work/{work}/end'
*/
const EndFolderWorkController = (args: { work: string | number } | [work: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: EndFolderWorkController.url(args, options),
    method: 'post',
})

EndFolderWorkController.definition = {
    methods: ["post"],
    url: '/folder-work/{work}/end',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\EndFolderWorkController::__invoke
* @route '/folder-work/{work}/end'
*/
EndFolderWorkController.url = (args: { work: string | number } | [work: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { work: args }
    }

    if (Array.isArray(args)) {
        args = {
            work: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        work: args.work,
    }

    return EndFolderWorkController.definition.url
            .replace('{work}', parsedArgs.work.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\EndFolderWorkController::__invoke
* @route '/folder-work/{work}/end'
*/
EndFolderWorkController.post = (args: { work: string | number } | [work: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: EndFolderWorkController.url(args, options),
    method: 'post',
})

export default EndFolderWorkController