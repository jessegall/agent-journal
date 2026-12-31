import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\ListWaitingStartsController::__invoke
* @route '/terminal/starts'
*/
const ListWaitingStartsController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ListWaitingStartsController.url(options),
    method: 'post',
})

ListWaitingStartsController.definition = {
    methods: ["post"],
    url: '/terminal/starts',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\ListWaitingStartsController::__invoke
* @route '/terminal/starts'
*/
ListWaitingStartsController.url = (options?: RouteQueryOptions) => {
    return ListWaitingStartsController.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\ListWaitingStartsController::__invoke
* @route '/terminal/starts'
*/
ListWaitingStartsController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ListWaitingStartsController.url(options),
    method: 'post',
})

export default ListWaitingStartsController