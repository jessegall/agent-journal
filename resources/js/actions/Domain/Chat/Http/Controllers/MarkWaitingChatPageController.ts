import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Controllers\MarkWaitingChatPageController::__invoke
* @route '/waiting-chat-page'
*/
const MarkWaitingChatPageController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: MarkWaitingChatPageController.url(options),
    method: 'post',
})

MarkWaitingChatPageController.definition = {
    methods: ["post"],
    url: '/waiting-chat-page',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Chat\Http\Controllers\MarkWaitingChatPageController::__invoke
* @route '/waiting-chat-page'
*/
MarkWaitingChatPageController.url = (options?: RouteQueryOptions) => {
    return MarkWaitingChatPageController.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Controllers\MarkWaitingChatPageController::__invoke
* @route '/waiting-chat-page'
*/
MarkWaitingChatPageController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: MarkWaitingChatPageController.url(options),
    method: 'post',
})

export default MarkWaitingChatPageController