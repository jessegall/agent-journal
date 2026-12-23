import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\PlaceChatCardController::__invoke
* @route '/chat-cards/{card}/place'
*/
export const place = (args: { card: string | number } | [card: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: place.url(args, options),
    method: 'post',
})

place.definition = {
    methods: ["post"],
    url: '/chat-cards/{card}/place',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\PlaceChatCardController::__invoke
* @route '/chat-cards/{card}/place'
*/
place.url = (args: { card: string | number } | [card: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return place.definition.url
            .replace('{card}', parsedArgs.card.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\PlaceChatCardController::__invoke
* @route '/chat-cards/{card}/place'
*/
place.post = (args: { card: string | number } | [card: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: place.url(args, options),
    method: 'post',
})

const cards = {
    place: Object.assign(place, place),
}

export default cards