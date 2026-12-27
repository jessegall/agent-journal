import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
import parts from './parts'
/**
* @see \Domain\Projects\Http\Controllers\TakeBundleWorkController::__invoke
* @route '/projects/bundles/work'
*/
export const work = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: work.url(options),
    method: 'get',
})

work.definition = {
    methods: ["get","head"],
    url: '/projects/bundles/work',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Projects\Http\Controllers\TakeBundleWorkController::__invoke
* @route '/projects/bundles/work'
*/
work.url = (options?: RouteQueryOptions) => {
    return work.definition.url + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\TakeBundleWorkController::__invoke
* @route '/projects/bundles/work'
*/
work.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: work.url(options),
    method: 'get',
})

/**
* @see \Domain\Projects\Http\Controllers\TakeBundleWorkController::__invoke
* @route '/projects/bundles/work'
*/
work.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: work.url(options),
    method: 'head',
})

/**
* @see \Domain\Projects\Http\Controllers\FinishBundleUploadController::__invoke
* @route '/projects/bundles/{project}/{bundle}/finish'
*/
export const finish = (args: { project: string | number, bundle: string | number } | [project: string | number, bundle: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: finish.url(args, options),
    method: 'post',
})

finish.definition = {
    methods: ["post"],
    url: '/projects/bundles/{project}/{bundle}/finish',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\FinishBundleUploadController::__invoke
* @route '/projects/bundles/{project}/{bundle}/finish'
*/
finish.url = (args: { project: string | number, bundle: string | number } | [project: string | number, bundle: string | number ], options?: RouteQueryOptions) => {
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

    return finish.definition.url
            .replace('{project}', parsedArgs.project.toString())
            .replace('{bundle}', parsedArgs.bundle.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\FinishBundleUploadController::__invoke
* @route '/projects/bundles/{project}/{bundle}/finish'
*/
finish.post = (args: { project: string | number, bundle: string | number } | [project: string | number, bundle: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: finish.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Projects\Http\Controllers\PublishProjectBundleController::__invoke
* @route '/projects/bundles/{project}/{bundle}/published'
*/
export const published = (args: { project: string | number, bundle: string | number } | [project: string | number, bundle: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: published.url(args, options),
    method: 'post',
})

published.definition = {
    methods: ["post"],
    url: '/projects/bundles/{project}/{bundle}/published',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\PublishProjectBundleController::__invoke
* @route '/projects/bundles/{project}/{bundle}/published'
*/
published.url = (args: { project: string | number, bundle: string | number } | [project: string | number, bundle: string | number ], options?: RouteQueryOptions) => {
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

    return published.definition.url
            .replace('{project}', parsedArgs.project.toString())
            .replace('{bundle}', parsedArgs.bundle.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\PublishProjectBundleController::__invoke
* @route '/projects/bundles/{project}/{bundle}/published'
*/
published.post = (args: { project: string | number, bundle: string | number } | [project: string | number, bundle: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: published.url(args, options),
    method: 'post',
})

const bundles = {
    work: Object.assign(work, work),
    parts: Object.assign(parts, parts),
    finish: Object.assign(finish, finish),
    published: Object.assign(published, published),
}

export default bundles