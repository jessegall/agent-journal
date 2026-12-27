import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Projects\Http\Controllers\UploadBundlePartController::__invoke
* @route '/projects/bundles/{project}/{bundle}/parts/{part}'
*/
const UploadBundlePartController = (args: { project: string | number, bundle: string | number, part: string | number } | [project: string | number, bundle: string | number, part: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UploadBundlePartController.url(args, options),
    method: 'post',
})

UploadBundlePartController.definition = {
    methods: ["post"],
    url: '/projects/bundles/{project}/{bundle}/parts/{part}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\UploadBundlePartController::__invoke
* @route '/projects/bundles/{project}/{bundle}/parts/{part}'
*/
UploadBundlePartController.url = (args: { project: string | number, bundle: string | number, part: string | number } | [project: string | number, bundle: string | number, part: string | number ], options?: RouteQueryOptions) => {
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

    return UploadBundlePartController.definition.url
            .replace('{project}', parsedArgs.project.toString())
            .replace('{bundle}', parsedArgs.bundle.toString())
            .replace('{part}', parsedArgs.part.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\UploadBundlePartController::__invoke
* @route '/projects/bundles/{project}/{bundle}/parts/{part}'
*/
UploadBundlePartController.post = (args: { project: string | number, bundle: string | number, part: string | number } | [project: string | number, bundle: string | number, part: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UploadBundlePartController.url(args, options),
    method: 'post',
})

export default UploadBundlePartController