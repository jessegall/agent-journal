import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../../wayfinder'
/**
* @see \Domain\Scripts\Http\Controllers\Pages\RenameScriptTemplateController::__invoke
* @see domain/Scripts/src/Http/Controllers/Pages/RenameScriptTemplateController.php:22
* @route '/scripts/templates/{template}/rename'
*/
const RenameScriptTemplateController = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RenameScriptTemplateController.url(args, options),
    method: 'post',
})

RenameScriptTemplateController.definition = {
    methods: ["post"],
    url: '/scripts/templates/{template}/rename',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Scripts\Http\Controllers\Pages\RenameScriptTemplateController::__invoke
* @see domain/Scripts/src/Http/Controllers/Pages/RenameScriptTemplateController.php:22
* @route '/scripts/templates/{template}/rename'
*/
RenameScriptTemplateController.url = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return RenameScriptTemplateController.definition.url
            .replace('{template}', parsedArgs.template.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Scripts\Http\Controllers\Pages\RenameScriptTemplateController::__invoke
* @see domain/Scripts/src/Http/Controllers/Pages/RenameScriptTemplateController.php:22
* @route '/scripts/templates/{template}/rename'
*/
RenameScriptTemplateController.post = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RenameScriptTemplateController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\RenameScriptTemplateController::__invoke
* @see domain/Scripts/src/Http/Controllers/Pages/RenameScriptTemplateController.php:22
* @route '/scripts/templates/{template}/rename'
*/
const RenameScriptTemplateControllerForm = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RenameScriptTemplateController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Scripts\Http\Controllers\Pages\RenameScriptTemplateController::__invoke
* @see domain/Scripts/src/Http/Controllers/Pages/RenameScriptTemplateController.php:22
* @route '/scripts/templates/{template}/rename'
*/
RenameScriptTemplateControllerForm.post = (args: { template: string | number } | [template: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RenameScriptTemplateController.url(args, options),
    method: 'post',
})

RenameScriptTemplateController.form = RenameScriptTemplateControllerForm

export default RenameScriptTemplateController