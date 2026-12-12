import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/projects'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/projects',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/projects'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/projects'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/projects'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/projects/{project}'
*/
export const show = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/projects/{project}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/projects/{project}'
*/
show.url = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { project: args }
    }

    if (Array.isArray(args)) {
        args = {
            project: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        project: args.project,
    }

    return show.definition.url
            .replace('{project}', parsedArgs.project.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/projects/{project}'
*/
show.get = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/projects/{project}'
*/
show.head = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Projects\Http\Controllers\CreateProjectController::__invoke
* @see domain/Projects/src/Http/Controllers/CreateProjectController.php:34
* @route '/projects'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/projects',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\CreateProjectController::__invoke
* @see domain/Projects/src/Http/Controllers/CreateProjectController.php:34
* @route '/projects'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\CreateProjectController::__invoke
* @see domain/Projects/src/Http/Controllers/CreateProjectController.php:34
* @route '/projects'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \Domain\Projects\Http\Controllers\CreateProjectLinkController::__invoke
* @see domain/Projects/src/Http/Controllers/CreateProjectLinkController.php:33
* @route '/projects/{project}/link'
*/
export const link = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: link.url(args, options),
    method: 'post',
})

link.definition = {
    methods: ["post"],
    url: '/projects/{project}/link',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\CreateProjectLinkController::__invoke
* @see domain/Projects/src/Http/Controllers/CreateProjectLinkController.php:33
* @route '/projects/{project}/link'
*/
link.url = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { project: args }
    }

    if (Array.isArray(args)) {
        args = {
            project: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        project: args.project,
    }

    return link.definition.url
            .replace('{project}', parsedArgs.project.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\CreateProjectLinkController::__invoke
* @see domain/Projects/src/Http/Controllers/CreateProjectLinkController.php:33
* @route '/projects/{project}/link'
*/
link.post = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: link.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Projects\Http\Controllers\ShowProjectLinkScriptController::__invoke
* @see domain/Projects/src/Http/Controllers/ShowProjectLinkScriptController.php:32
* @route '/projects/link/{code}.sh'
*/
export const linkScript = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: linkScript.url(args, options),
    method: 'get',
})

linkScript.definition = {
    methods: ["get","head"],
    url: '/projects/link/{code}.sh',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Projects\Http\Controllers\ShowProjectLinkScriptController::__invoke
* @see domain/Projects/src/Http/Controllers/ShowProjectLinkScriptController.php:32
* @route '/projects/link/{code}.sh'
*/
linkScript.url = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { code: args }
    }

    if (Array.isArray(args)) {
        args = {
            code: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        code: args.code,
    }

    return linkScript.definition.url
            .replace('{code}', parsedArgs.code.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\ShowProjectLinkScriptController::__invoke
* @see domain/Projects/src/Http/Controllers/ShowProjectLinkScriptController.php:32
* @route '/projects/link/{code}.sh'
*/
linkScript.get = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: linkScript.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Projects\Http\Controllers\ShowProjectLinkScriptController::__invoke
* @see domain/Projects/src/Http/Controllers/ShowProjectLinkScriptController.php:32
* @route '/projects/link/{code}.sh'
*/
linkScript.head = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: linkScript.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Projects\Http\Controllers\UpdateProjectLinkController::__invoke
* @see domain/Projects/src/Http/Controllers/UpdateProjectLinkController.php:35
* @route '/projects/link'
*/
export const linkFolder = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: linkFolder.url(options),
    method: 'post',
})

linkFolder.definition = {
    methods: ["post"],
    url: '/projects/link',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\UpdateProjectLinkController::__invoke
* @see domain/Projects/src/Http/Controllers/UpdateProjectLinkController.php:35
* @route '/projects/link'
*/
linkFolder.url = (options?: RouteQueryOptions) => {
    return linkFolder.definition.url + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\UpdateProjectLinkController::__invoke
* @see domain/Projects/src/Http/Controllers/UpdateProjectLinkController.php:35
* @route '/projects/link'
*/
linkFolder.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: linkFolder.url(options),
    method: 'post',
})

const projects = {
    index: Object.assign(index, index),
    show: Object.assign(show, show),
    store: Object.assign(store, store),
    link: Object.assign(link, link),
    linkScript: Object.assign(linkScript, linkScript),
    linkFolder: Object.assign(linkFolder, linkFolder),
}

export default projects