import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \Domain\Artifacts\Http\Controllers\ShowReleaseScreenController::__invoke
* @route '/artifact-screens/releases/{release}/{position}'
*/
export const screen = (args: { release: string | number, position: string | number } | [release: string | number, position: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: screen.url(args, options),
    method: 'get',
})

screen.definition = {
    methods: ["get","head"],
    url: '/artifact-screens/releases/{release}/{position}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Artifacts\Http\Controllers\ShowReleaseScreenController::__invoke
* @route '/artifact-screens/releases/{release}/{position}'
*/
screen.url = (args: { release: string | number, position: string | number } | [release: string | number, position: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            release: args[0],
            position: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        release: args.release,
        position: args.position,
    }

    return screen.definition.url
            .replace('{release}', parsedArgs.release.toString())
            .replace('{position}', parsedArgs.position.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Artifacts\Http\Controllers\ShowReleaseScreenController::__invoke
* @route '/artifact-screens/releases/{release}/{position}'
*/
screen.get = (args: { release: string | number, position: string | number } | [release: string | number, position: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: screen.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Artifacts\Http\Controllers\ShowReleaseScreenController::__invoke
* @route '/artifact-screens/releases/{release}/{position}'
*/
screen.head = (args: { release: string | number, position: string | number } | [release: string | number, position: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: screen.url(args, options),
    method: 'head',
})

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
* @see \Domain\Artifacts\Http\Controllers\RelabelReleaseController::__invoke
* @route '/artifacts/{artifact}/releases/{release}/labels'
*/
export const labels = (args: { artifact: string | number, release: string | number } | [artifact: string | number, release: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: labels.url(args, options),
    method: 'post',
})

labels.definition = {
    methods: ["post"],
    url: '/artifacts/{artifact}/releases/{release}/labels',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Artifacts\Http\Controllers\RelabelReleaseController::__invoke
* @route '/artifacts/{artifact}/releases/{release}/labels'
*/
labels.url = (args: { artifact: string | number, release: string | number } | [artifact: string | number, release: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            artifact: args[0],
            release: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        artifact: args.artifact,
        release: args.release,
    }

    return labels.definition.url
            .replace('{artifact}', parsedArgs.artifact.toString())
            .replace('{release}', parsedArgs.release.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Artifacts\Http\Controllers\RelabelReleaseController::__invoke
* @route '/artifacts/{artifact}/releases/{release}/labels'
*/
labels.post = (args: { artifact: string | number, release: string | number } | [artifact: string | number, release: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: labels.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Artifacts\Http\Controllers\ShowReleaseFileController::__invoke
* @route '/artifacts/{artifact}/releases/{release}/screens/{position}/file'
*/
export const file = (args: { artifact: string | number, release: string | number, position: string | number } | [artifact: string | number, release: string | number, position: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: file.url(args, options),
    method: 'get',
})

file.definition = {
    methods: ["get","head"],
    url: '/artifacts/{artifact}/releases/{release}/screens/{position}/file',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Artifacts\Http\Controllers\ShowReleaseFileController::__invoke
* @route '/artifacts/{artifact}/releases/{release}/screens/{position}/file'
*/
file.url = (args: { artifact: string | number, release: string | number, position: string | number } | [artifact: string | number, release: string | number, position: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            artifact: args[0],
            release: args[1],
            position: args[2],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        artifact: args.artifact,
        release: args.release,
        position: args.position,
    }

    return file.definition.url
            .replace('{artifact}', parsedArgs.artifact.toString())
            .replace('{release}', parsedArgs.release.toString())
            .replace('{position}', parsedArgs.position.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Artifacts\Http\Controllers\ShowReleaseFileController::__invoke
* @route '/artifacts/{artifact}/releases/{release}/screens/{position}/file'
*/
file.get = (args: { artifact: string | number, release: string | number, position: string | number } | [artifact: string | number, release: string | number, position: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: file.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Artifacts\Http\Controllers\ShowReleaseFileController::__invoke
* @route '/artifacts/{artifact}/releases/{release}/screens/{position}/file'
*/
file.head = (args: { artifact: string | number, release: string | number, position: string | number } | [artifact: string | number, release: string | number, position: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: file.url(args, options),
    method: 'head',
})

const releases = {
    screen: Object.assign(screen, screen),
    create: Object.assign(create, create),
    labels: Object.assign(labels, labels),
    file: Object.assign(file, file),
}

export default releases