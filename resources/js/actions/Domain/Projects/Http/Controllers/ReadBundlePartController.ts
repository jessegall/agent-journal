import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Projects\Http\Controllers\ReadBundlePartController::__invoke
* @route '/projects/bundles/{project}/{bundle}/parts/{part}'
*/
const ReadBundlePartController = (args: { project: string | number, bundle: string | number, part: string | number } | [project: string | number, bundle: string | number, part: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ReadBundlePartController.url(args, options),
    method: 'get',
})

ReadBundlePartController.definition = {
    methods: ["get","head"],
    url: '/projects/bundles/{project}/{bundle}/parts/{part}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Projects\Http\Controllers\ReadBundlePartController::__invoke
* @route '/projects/bundles/{project}/{bundle}/parts/{part}'
*/
ReadBundlePartController.url = (args: { project: string | number, bundle: string | number, part: string | number } | [project: string | number, bundle: string | number, part: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            project: args[0],
            bundle: args[1],
            part: args[2],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        project: args.project,
        bundle: args.bundle,
        part: args.part,
    }

    return ReadBundlePartController.definition.url
            .replace('{project}', parsedArgs.project.toString())
            .replace('{bundle}', parsedArgs.bundle.toString())
            .replace('{part}', parsedArgs.part.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\ReadBundlePartController::__invoke
* @route '/projects/bundles/{project}/{bundle}/parts/{part}'
*/
ReadBundlePartController.get = (args: { project: string | number, bundle: string | number, part: string | number } | [project: string | number, bundle: string | number, part: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ReadBundlePartController.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Projects\Http\Controllers\ReadBundlePartController::__invoke
* @route '/projects/bundles/{project}/{bundle}/parts/{part}'
*/
ReadBundlePartController.head = (args: { project: string | number, bundle: string | number, part: string | number } | [project: string | number, bundle: string | number, part: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ReadBundlePartController.url(args, options),
    method: 'head',
})

export default ReadBundlePartController