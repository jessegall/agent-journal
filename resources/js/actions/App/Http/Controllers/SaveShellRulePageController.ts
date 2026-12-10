import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\SaveShellRulePageController::__invoke
* @see app/Http/Controllers/SaveShellRulePageController.php:18
* @route '/processes/rules/save'
*/
const SaveShellRulePageController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SaveShellRulePageController.url(options),
    method: 'post',
})

SaveShellRulePageController.definition = {
    methods: ["post"],
    url: '/processes/rules/save',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\SaveShellRulePageController::__invoke
* @see app/Http/Controllers/SaveShellRulePageController.php:18
* @route '/processes/rules/save'
*/
SaveShellRulePageController.url = (options?: RouteQueryOptions) => {
    return SaveShellRulePageController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\SaveShellRulePageController::__invoke
* @see app/Http/Controllers/SaveShellRulePageController.php:18
* @route '/processes/rules/save'
*/
SaveShellRulePageController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SaveShellRulePageController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SaveShellRulePageController::__invoke
* @see app/Http/Controllers/SaveShellRulePageController.php:18
* @route '/processes/rules/save'
*/
const SaveShellRulePageControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SaveShellRulePageController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\SaveShellRulePageController::__invoke
* @see app/Http/Controllers/SaveShellRulePageController.php:18
* @route '/processes/rules/save'
*/
SaveShellRulePageControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SaveShellRulePageController.url(options),
    method: 'post',
})

SaveShellRulePageController.form = SaveShellRulePageControllerForm

export default SaveShellRulePageController