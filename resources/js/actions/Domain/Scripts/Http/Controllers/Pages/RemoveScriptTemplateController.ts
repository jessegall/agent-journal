import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../../wayfinder'
/**
* @see \Domain\Scripts\Http\Controllers\Pages\RemoveScriptTemplateController::__invoke
* @see domain/Scripts/src/Http/Controllers/Pages/RemoveScriptTemplateController.php:21
* @route '/scripts/templates/{template}'
*/
const RemoveScriptTemplateController = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: RemoveScriptTemplateController.url(args, options),
    method: 'delete',
})

RemoveScriptTemplateController.definition = {
    methods: ["delete"],
    url: '/scripts/templates/{template}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \Domain\Scripts\Http\Controllers\Pages\RemoveScriptTemplateController::__invoke
* @see domain/Scripts/src/Http/Controllers/Pages/RemoveScriptTemplateController.php:21
* @route '/scripts/templates/{template}'
*/
RemoveScriptTemplateController.url = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { template: args }
    }

    if (Array.isArray(args)) {
        args = {
            template: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        template: args.template,
    }

    return RemoveScriptTemplateController.definition.url
            .replace('{template}', parsedArgs.template.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Scripts\Http\Controllers\Pages\RemoveScriptTemplateController::__invoke
* @see domain/Scripts/src/Http/Controllers/Pages/RemoveScriptTemplateController.php:21
* @route '/scripts/templates/{template}'
*/
RemoveScriptTemplateController.delete = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: RemoveScriptTemplateController.url(args, options),
    method: 'delete',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\RemoveScriptTemplateController::__invoke
* @see domain/Scripts/src/Http/Controllers/Pages/RemoveScriptTemplateController.php:21
* @route '/scripts/templates/{template}'
*/
const RemoveScriptTemplateControllerForm = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RemoveScriptTemplateController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\RemoveScriptTemplateController::__invoke
* @see domain/Scripts/src/Http/Controllers/Pages/RemoveScriptTemplateController.php:21
* @route '/scripts/templates/{template}'
*/
RemoveScriptTemplateControllerForm.delete = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RemoveScriptTemplateController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'DELETE',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

RemoveScriptTemplateController.form = RemoveScriptTemplateControllerForm

export default RemoveScriptTemplateController