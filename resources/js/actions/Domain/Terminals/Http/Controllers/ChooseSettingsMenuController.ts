import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\ChooseSettingsMenuController::__invoke
* @route '/terminal/menus/v1/settings'
*/
const ChooseSettingsMenuController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ChooseSettingsMenuController.url(options),
    method: 'post',
})

ChooseSettingsMenuController.definition = {
    methods: ["post"],
    url: '/terminal/menus/v1/settings',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\ChooseSettingsMenuController::__invoke
* @route '/terminal/menus/v1/settings'
*/
ChooseSettingsMenuController.url = (options?: RouteQueryOptions) => {
    return ChooseSettingsMenuController.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ChooseSettingsMenuController::__invoke
* @route '/terminal/menus/v1/settings'
*/
ChooseSettingsMenuController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ChooseSettingsMenuController.url(options),
    method: 'post',
})

export default ChooseSettingsMenuController