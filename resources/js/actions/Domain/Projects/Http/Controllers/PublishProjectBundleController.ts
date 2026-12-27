import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Projects\Http\Controllers\PublishProjectBundleController::__invoke
* @route '/projects/bundles/{project}/{bundle}/published'
*/
const PublishProjectBundleController = (args: { project: string | number, bundle: string | number } | [project: string | number, bundle: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: PublishProjectBundleController.url(args, options),
    method: 'post',
})

PublishProjectBundleController.definition = {
    methods: ["post"],
    url: '/projects/bundles/{project}/{bundle}/published',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\PublishProjectBundleController::__invoke
* @route '/projects/bundles/{project}/{bundle}/published'
*/
PublishProjectBundleController.url = (args: { project: string | number, bundle: string | number } | [project: string | number, bundle: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            project: args[0],
            bundle: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        project: args.project,
        bundle: args.bundle,
    }

    return PublishProjectBundleController.definition.url
            .replace('{project}', parsedArgs.project.toString())
            .replace('{bundle}', parsedArgs.bundle.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\PublishProjectBundleController::__invoke
* @route '/projects/bundles/{project}/{bundle}/published'
*/
PublishProjectBundleController.post = (args: { project: string | number, bundle: string | number } | [project: string | number, bundle: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: PublishProjectBundleController.url(args, options),
    method: 'post',
})

export default PublishProjectBundleController