import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Projects\Http\Controllers\KeepFolderWorkOutputController::__invoke
* @route '/folder-work/{work}/output'
*/
const KeepFolderWorkOutputController = (args: { work: string | number } | [work: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: KeepFolderWorkOutputController.url(args, options),
    method: 'post',
})

KeepFolderWorkOutputController.definition = {
    methods: ["post"],
    url: '/folder-work/{work}/output',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\KeepFolderWorkOutputController::__invoke
* @route '/folder-work/{work}/output'
*/
KeepFolderWorkOutputController.url = (args: { work: string | number } | [work: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return KeepFolderWorkOutputController.definition.url
            .replace('{work}', parsedArgs.work.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\KeepFolderWorkOutputController::__invoke
* @route '/folder-work/{work}/output'
*/
KeepFolderWorkOutputController.post = (args: { work: string | number } | [work: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: KeepFolderWorkOutputController.url(args, options),
    method: 'post',
})

export default KeepFolderWorkOutputController