import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Projects\Http\Controllers\DeleteProjectController::__invoke
* @see domain/Projects/src/Http/Controllers/DeleteProjectController.php:35
* @route '/projects/{project}'
*/
const DeleteProjectController = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: DeleteProjectController.url(args, options),
    method: 'delete',
})

DeleteProjectController.definition = {
    methods: ["delete"],
    url: '/projects/{project}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \Domain\Projects\Http\Controllers\DeleteProjectController::__invoke
* @see domain/Projects/src/Http/Controllers/DeleteProjectController.php:35
* @route '/projects/{project}'
*/
DeleteProjectController.url = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return DeleteProjectController.definition.url
            .replace('{project}', parsedArgs.project.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\DeleteProjectController::__invoke
* @see domain/Projects/src/Http/Controllers/DeleteProjectController.php:35
* @route '/projects/{project}'
*/
DeleteProjectController.delete = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: DeleteProjectController.url(args, options),
    method: 'delete',
})

/**
* @see \Domain\Projects\Http\Controllers\DeleteProjectController::__invoke
* @see domain/Projects/src/Http/Controllers/DeleteProjectController.php:35
* @route '/projects/{project}'
*/
const DeleteProjectControllerForm = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: DeleteProjectController.url(args, {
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
DeleteProjectControllerForm.delete = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: DeleteProjectController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

DeleteProjectController.form = DeleteProjectControllerForm

export default DeleteProjectController