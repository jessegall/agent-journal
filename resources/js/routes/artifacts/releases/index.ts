import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \Domain\Artifacts\Http\Controllers\PrepareReleaseController::__invoke
* @route '/artifacts/{artifact}/releases'
*/
export const create = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: create.url(args, options),
    method: 'post',
})

create.definition = {
    methods: ["post"],
    url: '/artifacts/{artifact}/releases',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Artifacts\Http\Controllers\PrepareReleaseController::__invoke
* @route '/artifacts/{artifact}/releases'
*/
create.url = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { artifact: args }
    }

    if (Array.isArray(args)) {
        args = {
            artifact: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        artifact: args.artifact,
    }

    return create.definition.url
            .replace('{artifact}', parsedArgs.artifact.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Artifacts\Http\Controllers\PrepareReleaseController::__invoke
* @route '/artifacts/{artifact}/releases'
*/
create.post = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: create.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Artifacts\Http\Controllers\PreviewReleaseController::__invoke
* @route '/artifacts/{artifact}/releases/preview'
*/
export const preview = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: preview.url(args, options),
    method: 'post',
})

preview.definition = {
    methods: ["post"],
    url: '/artifacts/{artifact}/releases/preview',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Artifacts\Http\Controllers\PreviewReleaseController::__invoke
* @route '/artifacts/{artifact}/releases/preview'
*/
preview.url = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { artifact: args }
    }

    if (Array.isArray(args)) {
        args = {
            artifact: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        artifact: args.artifact,
    }

    return preview.definition.url
            .replace('{artifact}', parsedArgs.artifact.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Artifacts\Http\Controllers\PreviewReleaseController::__invoke
* @route '/artifacts/{artifact}/releases/preview'
*/
preview.post = (args: { artifact: string | number } | [artifact: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: preview.url(args, options),
    method: 'post',
})

const releases = {
    create: Object.assign(create, create),
    preview: Object.assign(preview, preview),
}

export default releases