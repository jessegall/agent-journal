import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Chat\Http\Pages\ChatsIndexPage::__invoke
* @see domain/Chat/src/Http/Pages/ChatsIndexPage.php:30
* @route '/chats'
*/
const ChatsIndexPage = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ChatsIndexPage.url(options),
    method: 'get',
})

ChatsIndexPage.definition = {
    methods: ["get","head"],
    url: '/chats',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Chat\Http\Pages\ChatsIndexPage::__invoke
* @see domain/Chat/src/Http/Pages/ChatsIndexPage.php:30
* @route '/chats'
*/
ChatsIndexPage.url = (options?: RouteQueryOptions) => {
    return ChatsIndexPage.definition.url + queryParams(options)
}

/**
* @see \Domain\Chat\Http\Pages\ChatsIndexPage::__invoke
* @see domain/Chat/src/Http/Pages/ChatsIndexPage.php:30
* @route '/chats'
*/
ChatsIndexPage.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ChatsIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Pages\ChatsIndexPage::__invoke
* @see domain/Chat/src/Http/Pages/ChatsIndexPage.php:30
* @route '/chats'
*/
ChatsIndexPage.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ChatsIndexPage.url(options),
    method: 'head',
})

/**
* @see \Domain\Chat\Http\Pages\ChatsIndexPage::__invoke
* @see domain/Chat/src/Http/Pages/ChatsIndexPage.php:30
* @route '/chats'
*/
const ChatsIndexPageForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ChatsIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Pages\ChatsIndexPage::__invoke
* @see domain/Chat/src/Http/Pages/ChatsIndexPage.php:30
* @route '/chats'
*/
ChatsIndexPageForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ChatsIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Chat\Http\Pages\ChatsIndexPage::__invoke
* @see domain/Chat/src/Http/Pages/ChatsIndexPage.php:30
* @route '/chats'
*/
ChatsIndexPageForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ChatsIndexPage.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ChatsIndexPage.form = ChatsIndexPageForm

export default ChatsIndexPage