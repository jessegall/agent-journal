import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\OfferMachineController::__invoke
* @route '/settings/machines/line'
*/
const OfferMachineController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: OfferMachineController.url(options),
    method: 'post',
})

OfferMachineController.definition = {
    methods: ["post"],
    url: '/settings/machines/line',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\OfferMachineController::__invoke
* @route '/settings/machines/line'
*/
OfferMachineController.url = (options?: RouteQueryOptions) => {
    return OfferMachineController.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\OfferMachineController::__invoke
* @route '/settings/machines/line'
*/
OfferMachineController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: OfferMachineController.url(options),
    method: 'post',
})

export default OfferMachineController