import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\PlaceChatCardController::__invoke
* @route '/chat-cards/{card}/place'
*/
const PlaceChatCardController = (args: { card: string | number } | [card: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: PlaceChatCardController.url(args, options),
    method: 'post',
})

PlaceChatCardController.definition = {
    methods: ["post"],
    url: '/chat-cards/{card}/place',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\PlaceChatCardController::__invoke
* @route '/chat-cards/{card}/place'
*/
PlaceChatCardController.url = (args: { card: string | number } | [card: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { card: args }
    }

    if (Array.isArray(args)) {
        args = {
            card: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        card: args.card,
    }

    return PlaceChatCardController.definition.url
            .replace('{card}', parsedArgs.card.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\PlaceChatCardController::__invoke
* @route '/chat-cards/{card}/place'
*/
PlaceChatCardController.post = (args: { card: string | number } | [card: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: PlaceChatCardController.url(args, options),
    method: 'post',
})

export default PlaceChatCardController