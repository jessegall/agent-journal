import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Connections\ProjectsController::index
* @see Http/Controllers/Connections/ProjectsController.php:17
* @route '/connections/projects'
*/
const indexa404bb26464cb2e5c78ee97f5516d77e = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: indexa404bb26464cb2e5c78ee97f5516d77e.url(options),
    method: 'get',
})

indexa404bb26464cb2e5c78ee97f5516d77e.definition = {
    methods: ["get","head"],
    url: '/connections/projects',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Connections\ProjectsController::index
* @see Http/Controllers/Connections/ProjectsController.php:17
* @route '/connections/projects'
*/
indexa404bb26464cb2e5c78ee97f5516d77e.url = (options?: RouteQueryOptions) => {
    return indexa404bb26464cb2e5c78ee97f5516d77e.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Connections\ProjectsController::index
* @see Http/Controllers/Connections/ProjectsController.php:17
* @route '/connections/projects'
*/
indexa404bb26464cb2e5c78ee97f5516d77e.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: indexa404bb26464cb2e5c78ee97f5516d77e.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Connections\ProjectsController::index
* @see Http/Controllers/Connections/ProjectsController.php:17
* @route '/connections/projects'
*/
indexa404bb26464cb2e5c78ee97f5516d77e.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: indexa404bb26464cb2e5c78ee97f5516d77e.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Connections\ProjectsController::index
* @see Http/Controllers/Connections/ProjectsController.php:17
* @route '/connections/projects'
*/
const indexa404bb26464cb2e5c78ee97f5516d77eForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexa404bb26464cb2e5c78ee97f5516d77e.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Connections\ProjectsController::index
* @see Http/Controllers/Connections/ProjectsController.php:17
* @route '/connections/projects'
*/
indexa404bb26464cb2e5c78ee97f5516d77eForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexa404bb26464cb2e5c78ee97f5516d77e.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Connections\ProjectsController::index
* @see Http/Controllers/Connections/ProjectsController.php:17
* @route '/connections/projects'
*/
indexa404bb26464cb2e5c78ee97f5516d77eForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: indexa404bb26464cb2e5c78ee97f5516d77e.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

indexa404bb26464cb2e5c78ee97f5516d77e.form = indexa404bb26464cb2e5c78ee97f5516d77eForm
/**
* @see \App\Http\Controllers\Connections\ProjectsController::index
* @see Http/Controllers/Connections/ProjectsController.php:17
* @route '/connections/projects/{project}'
*/
const index29f2ecc9a95ce51f484270f24e388362 = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index29f2ecc9a95ce51f484270f24e388362.url(args, options),
    method: 'get',
})

index29f2ecc9a95ce51f484270f24e388362.definition = {
    methods: ["get","head"],
    url: '/connections/projects/{project}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Connections\ProjectsController::index
* @see Http/Controllers/Connections/ProjectsController.php:17
* @route '/connections/projects/{project}'
*/
index29f2ecc9a95ce51f484270f24e388362.url = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return index29f2ecc9a95ce51f484270f24e388362.definition.url
            .replace('{project}', parsedArgs.project.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Connections\ProjectsController::index
* @see Http/Controllers/Connections/ProjectsController.php:17
* @route '/connections/projects/{project}'
*/
index29f2ecc9a95ce51f484270f24e388362.get = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index29f2ecc9a95ce51f484270f24e388362.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Connections\ProjectsController::index
* @see Http/Controllers/Connections/ProjectsController.php:17
* @route '/connections/projects/{project}'
*/
index29f2ecc9a95ce51f484270f24e388362.head = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index29f2ecc9a95ce51f484270f24e388362.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Connections\ProjectsController::index
* @see Http/Controllers/Connections/ProjectsController.php:17
* @route '/connections/projects/{project}'
*/
const index29f2ecc9a95ce51f484270f24e388362Form = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index29f2ecc9a95ce51f484270f24e388362.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Connections\ProjectsController::index
* @see Http/Controllers/Connections/ProjectsController.php:17
* @route '/connections/projects/{project}'
*/
index29f2ecc9a95ce51f484270f24e388362Form.get = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index29f2ecc9a95ce51f484270f24e388362.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Connections\ProjectsController::index
* @see Http/Controllers/Connections/ProjectsController.php:17
* @route '/connections/projects/{project}'
*/
index29f2ecc9a95ce51f484270f24e388362Form.head = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index29f2ecc9a95ce51f484270f24e388362.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index29f2ecc9a95ce51f484270f24e388362.form = index29f2ecc9a95ce51f484270f24e388362Form

/**
* Multiple routes resolve to \App\Http\Controllers\Connections\ProjectsController::index, so this export is a
* dictionary keyed by URI rather than a callable, with the verbs prefixed where two routes share a URI.
* Call a specific route with `index['<key>'](...)`, or import the route by name from your
* generated `routes/` directory.
*/
export const index = {
    '/connections/projects': indexa404bb26464cb2e5c78ee97f5516d77e,
    '/connections/projects/{project}': index29f2ecc9a95ce51f484270f24e388362,
}

const ProjectsController = { index }

export default ProjectsController