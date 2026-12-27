import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \Domain\Projects\Http\Controllers\ReadBundlePartController::__invoke
* @route '/projects/bundles/{project}/{bundle}/parts/{part}'
*/
export const show = (args: { project: string | number, bundle: string | number, part: string | number } | [project: string | number, bundle: string | number, part: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/projects/bundles/{project}/{bundle}/parts/{part}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Projects\Http\Controllers\ReadBundlePartController::__invoke
* @route '/projects/bundles/{project}/{bundle}/parts/{part}'
*/
show.url = (args: { project: string | number, bundle: string | number, part: string | number } | [project: string | number, bundle: string | number, part: string | number ], options?: RouteQueryOptions) => {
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

    return show.definition.url
            .replace('{project}', parsedArgs.project.toString())
            .replace('{bundle}', parsedArgs.bundle.toString())
            .replace('{part}', parsedArgs.part.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\ReadBundlePartController::__invoke
* @route '/projects/bundles/{project}/{bundle}/parts/{part}'
*/
show.get = (args: { project: string | number, bundle: string | number, part: string | number } | [project: string | number, bundle: string | number, part: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Projects\Http\Controllers\ReadBundlePartController::__invoke
* @route '/projects/bundles/{project}/{bundle}/parts/{part}'
*/
show.head = (args: { project: string | number, bundle: string | number, part: string | number } | [project: string | number, bundle: string | number, part: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Projects\Http\Controllers\UploadBundlePartController::__invoke
* @route '/projects/bundles/{project}/{bundle}/parts/{part}'
*/
export const store = (args: { project: string | number, bundle: string | number, part: string | number } | [project: string | number, bundle: string | number, part: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/projects/bundles/{project}/{bundle}/parts/{part}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\UploadBundlePartController::__invoke
* @route '/projects/bundles/{project}/{bundle}/parts/{part}'
*/
store.url = (args: { project: string | number, bundle: string | number, part: string | number } | [project: string | number, bundle: string | number, part: string | number ], options?: RouteQueryOptions) => {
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

    return store.definition.url
            .replace('{project}', parsedArgs.project.toString())
            .replace('{bundle}', parsedArgs.bundle.toString())
            .replace('{part}', parsedArgs.part.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\UploadBundlePartController::__invoke
* @route '/projects/bundles/{project}/{bundle}/parts/{part}'
*/
store.post = (args: { project: string | number, bundle: string | number, part: string | number } | [project: string | number, bundle: string | number, part: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

const parts = {
    show: Object.assign(show, show),
    store: Object.assign(store, store),
}

export default parts