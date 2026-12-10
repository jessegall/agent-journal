import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Pages\ChatShowPage::__invoke
* @see domain/Chat/src/Http/Pages/ChatShowPage.php:30
* @route '/chats/{inbox}'
*/
const ChatShowPage = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ChatShowPage.url(args, options),
    method: 'get',
})

ChatShowPage.definition = {
    methods: ["get","head"],
    url: '/chats/{inbox}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Chat\Http\Pages\ChatShowPage::__invoke
* @see domain/Chat/src/Http/Pages/ChatShowPage.php:30
* @route '/chats/{inbox}'
*/
ChatShowPage.url = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { inbox: args }
    }

    if (Array.isArray(args)) {
        args = {
            inbox: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        inbox: args.inbox,
    }

    return ChatShowPage.definition.url
            .replace('{inbox}', parsedArgs.inbox.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Pages\ChatShowPage::__invoke
* @see domain/Chat/src/Http/Pages/ChatShowPage.php:30
* @route '/chats/{inbox}'
*/
ChatShowPage.get = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ChatShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Pages\ChatShowPage::__invoke
* @see domain/Chat/src/Http/Pages/ChatShowPage.php:30
* @route '/chats/{inbox}'
*/
ChatShowPage.head = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ChatShowPage.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Chat\Http\Pages\ChatShowPage::__invoke
* @see domain/Chat/src/Http/Pages/ChatShowPage.php:30
* @route '/chats/{inbox}'
*/
const ChatShowPageForm = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ChatShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Pages\ChatShowPage::__invoke
* @see domain/Chat/src/Http/Pages/ChatShowPage.php:30
* @route '/chats/{inbox}'
*/
ChatShowPageForm.get = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ChatShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Pages\ChatShowPage::__invoke
* @see domain/Chat/src/Http/Pages/ChatShowPage.php:30
* @route '/chats/{inbox}'
*/
ChatShowPageForm.head = (args: { inbox: string | number } | [inbox: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ChatShowPage.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ChatShowPage.form = ChatShowPageForm

export default ChatShowPage