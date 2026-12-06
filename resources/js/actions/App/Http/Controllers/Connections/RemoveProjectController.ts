import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Connections\RemoveProjectController::__invoke
* @see app/Http/Controllers/Connections/RemoveProjectController.php:19
* @route '/connections/projects/{project}'
*/
const RemoveProjectController = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: RemoveProjectController.url(args, options),
    method: 'delete',
})

RemoveProjectController.definition = {
    methods: ["delete"],
    url: '/connections/projects/{project}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\Connections\RemoveProjectController::__invoke
* @see app/Http/Controllers/Connections/RemoveProjectController.php:19
* @route '/connections/projects/{project}'
*/
RemoveProjectController.url = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return RemoveProjectController.definition.url
            .replace('{project}', parsedArgs.project.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Connections\RemoveProjectController::__invoke
* @see app/Http/Controllers/Connections/RemoveProjectController.php:19
* @route '/connections/projects/{project}'
*/
RemoveProjectController.delete = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: RemoveProjectController.url(args, options),
    method: 'delete',
})

/**
* @see \App\Http\Controllers\Connections\RemoveProjectController::__invoke
* @see app/Http/Controllers/Connections/RemoveProjectController.php:19
* @route '/connections/projects/{project}'
*/
const RemoveProjectControllerForm = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RemoveProjectController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Connections\RemoveProjectController::__invoke
* @see app/Http/Controllers/Connections/RemoveProjectController.php:19
* @route '/connections/projects/{project}'
*/
RemoveProjectControllerForm.delete = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RemoveProjectController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

RemoveProjectController.form = RemoveProjectControllerForm

export default RemoveProjectController