import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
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
* @route '/projects'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/projects'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/projects'
*/
indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index.form = indexForm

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
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/projects/{project}'
*/
const showForm = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/projects/{project}'
*/
showForm.get = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\RenderPageController::__invoke
* @see Http/Controllers/RenderPageController.php:24
* @route '/projects/{project}'
*/
showForm.head = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show.form = showForm

/**
* @see \Domain\Projects\Http\Controllers\CreateProjectController::__invoke
* @see domain/Projects/src/Http/Controllers/CreateProjectController.php:36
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
* @see domain/Projects/src/Http/Controllers/CreateProjectController.php:36
* @route '/projects'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\CreateProjectController::__invoke
* @see domain/Projects/src/Http/Controllers/CreateProjectController.php:36
* @route '/projects'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \Domain\Projects\Http\Controllers\CreateProjectController::__invoke
* @see domain/Projects/src/Http/Controllers/CreateProjectController.php:36
* @route '/projects'
*/
const storeForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

/**
* @see \Domain\Projects\Http\Controllers\CreateProjectController::__invoke
* @see domain/Projects/src/Http/Controllers/CreateProjectController.php:36
* @route '/projects'
*/
storeForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: store.url(options),
    method: 'post',
})

store.form = storeForm

/**
* @see \Domain\Projects\Http\Controllers\DeleteProjectController::__invoke
* @see domain/Projects/src/Http/Controllers/DeleteProjectController.php:35
* @route '/projects/{project}'
*/
export const deleteMethod = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: deleteMethod.url(args, options),
    method: 'delete',
})

deleteMethod.definition = {
    methods: ["delete"],
    url: '/projects/{project}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \Domain\Projects\Http\Controllers\DeleteProjectController::__invoke
* @see domain/Projects/src/Http/Controllers/DeleteProjectController.php:35
* @route '/projects/{project}'
*/
deleteMethod.url = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return deleteMethod.definition.url
            .replace('{project}', parsedArgs.project.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\DeleteProjectController::__invoke
* @see domain/Projects/src/Http/Controllers/DeleteProjectController.php:35
* @route '/projects/{project}'
*/
deleteMethod.delete = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: deleteMethod.url(args, options),
    method: 'delete',
})

/**
* @see \Domain\Projects\Http\Controllers\DeleteProjectController::__invoke
* @see domain/Projects/src/Http/Controllers/DeleteProjectController.php:35
* @route '/projects/{project}'
*/
const deleteMethodForm = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: deleteMethod.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Domain\Projects\Http\Controllers\DeleteProjectController::__invoke
* @see domain/Projects/src/Http/Controllers/DeleteProjectController.php:35
* @route '/projects/{project}'
*/
deleteMethodForm.delete = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: deleteMethod.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

deleteMethod.form = deleteMethodForm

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
* @see \Domain\Projects\Http\Controllers\CreateProjectLinkController::__invoke
* @see domain/Projects/src/Http/Controllers/CreateProjectLinkController.php:33
* @route '/projects/{project}/link'
*/
const linkForm = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: link.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Projects\Http\Controllers\CreateProjectLinkController::__invoke
* @see domain/Projects/src/Http/Controllers/CreateProjectLinkController.php:33
* @route '/projects/{project}/link'
*/
linkForm.post = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: link.url(args, options),
    method: 'post',
})

link.form = linkForm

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
* @see \Domain\Projects\Http\Controllers\ShowProjectLinkScriptController::__invoke
* @see domain/Projects/src/Http/Controllers/ShowProjectLinkScriptController.php:32
* @route '/projects/link/{code}.sh'
*/
const linkScriptForm = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: linkScript.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Projects\Http\Controllers\ShowProjectLinkScriptController::__invoke
* @see domain/Projects/src/Http/Controllers/ShowProjectLinkScriptController.php:32
* @route '/projects/link/{code}.sh'
*/
linkScriptForm.get = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: linkScript.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Projects\Http\Controllers\ShowProjectLinkScriptController::__invoke
* @see domain/Projects/src/Http/Controllers/ShowProjectLinkScriptController.php:32
* @route '/projects/link/{code}.sh'
*/
linkScriptForm.head = (args: { code: string | number } | [code: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: linkScript.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

linkScript.form = linkScriptForm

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

/**
* @see \Domain\Projects\Http\Controllers\UpdateProjectLinkController::__invoke
* @see domain/Projects/src/Http/Controllers/UpdateProjectLinkController.php:35
* @route '/projects/link'
*/
const linkFolderForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: linkFolder.url(options),
    method: 'post',
})

/**
* @see \Domain\Projects\Http\Controllers\UpdateProjectLinkController::__invoke
* @see domain/Projects/src/Http/Controllers/UpdateProjectLinkController.php:35
* @route '/projects/link'
*/
linkFolderForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: linkFolder.url(options),
    method: 'post',
})

linkFolder.form = linkFolderForm

const projects = {
    index: Object.assign(index, index),
    show: Object.assign(show, show),
    store: Object.assign(store, store),
    delete: Object.assign(deleteMethod, deleteMethod),
    link: Object.assign(link, link),
    linkScript: Object.assign(linkScript, linkScript),
    linkFolder: Object.assign(linkFolder, linkFolder),
}

export default projects