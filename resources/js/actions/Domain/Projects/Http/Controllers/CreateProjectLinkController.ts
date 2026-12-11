import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Projects\Http\Controllers\CreateProjectLinkController::__invoke
* @see domain/Projects/src/Http/Controllers/CreateProjectLinkController.php:34
* @route '/projects/{project}/link'
*/
const CreateProjectLinkController = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateProjectLinkController.url(args, options),
    method: 'post',
})

CreateProjectLinkController.definition = {
    methods: ["post"],
    url: '/projects/{project}/link',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\CreateProjectLinkController::__invoke
* @see domain/Projects/src/Http/Controllers/CreateProjectLinkController.php:34
* @route '/projects/{project}/link'
*/
CreateProjectLinkController.url = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return CreateProjectLinkController.definition.url
            .replace('{project}', parsedArgs.project.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\CreateProjectLinkController::__invoke
* @see domain/Projects/src/Http/Controllers/CreateProjectLinkController.php:34
* @route '/projects/{project}/link'
*/
CreateProjectLinkController.post = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateProjectLinkController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Projects\Http\Controllers\CreateProjectLinkController::__invoke
* @see domain/Projects/src/Http/Controllers/CreateProjectLinkController.php:34
* @route '/projects/{project}/link'
*/
const CreateProjectLinkControllerForm = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateProjectLinkController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Projects\Http\Controllers\CreateProjectLinkController::__invoke
* @see domain/Projects/src/Http/Controllers/CreateProjectLinkController.php:34
* @route '/projects/{project}/link'
*/
CreateProjectLinkControllerForm.post = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateProjectLinkController.url(args, options),
    method: 'post',
})

CreateProjectLinkController.form = CreateProjectLinkControllerForm

export default CreateProjectLinkController