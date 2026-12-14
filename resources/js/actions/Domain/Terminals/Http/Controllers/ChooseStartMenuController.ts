import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\ChooseStartMenuController::__invoke
* @route '/terminal/menus/v1/start'
*/
const ChooseStartMenuController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ChooseStartMenuController.url(options),
    method: 'post',
})

ChooseStartMenuController.definition = {
    methods: ["post"],
    url: '/terminal/menus/v1/start',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\ChooseStartMenuController::__invoke
* @route '/terminal/menus/v1/start'
*/
ChooseStartMenuController.url = (options?: RouteQueryOptions) => {
    return ChooseStartMenuController.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ChooseStartMenuController::__invoke
* @route '/terminal/menus/v1/start'
*/
ChooseStartMenuController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ChooseStartMenuController.url(options),
    method: 'post',
})

export default ChooseStartMenuController