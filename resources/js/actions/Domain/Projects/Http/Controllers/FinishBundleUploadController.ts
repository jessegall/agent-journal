import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Projects\Http\Controllers\FinishBundleUploadController::__invoke
* @route '/projects/bundles/{project}/{bundle}/finish'
*/
const FinishBundleUploadController = (args: { project: string | number, bundle: string | number } | [project: string | number, bundle: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: FinishBundleUploadController.url(args, options),
    method: 'post',
})

FinishBundleUploadController.definition = {
    methods: ["post"],
    url: '/projects/bundles/{project}/{bundle}/finish',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\FinishBundleUploadController::__invoke
* @route '/projects/bundles/{project}/{bundle}/finish'
*/
FinishBundleUploadController.url = (args: { project: string | number, bundle: string | number } | [project: string | number, bundle: string | number ], options?: RouteQueryOptions) => {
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

    return FinishBundleUploadController.definition.url
            .replace('{project}', parsedArgs.project.toString())
            .replace('{bundle}', parsedArgs.bundle.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\FinishBundleUploadController::__invoke
* @route '/projects/bundles/{project}/{bundle}/finish'
*/
FinishBundleUploadController.post = (args: { project: string | number, bundle: string | number } | [project: string | number, bundle: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: FinishBundleUploadController.url(args, options),
    method: 'post',
})

export default FinishBundleUploadController