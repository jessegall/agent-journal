import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Profiles\Http\Controllers\ReplaceScriptEditorChatController::__invoke
* @see domain/Profiles/src/Http/Controllers/ReplaceScriptEditorChatController.php:17
* @route '/scripts/{profile}/chat/{placement}/replace'
*/
const ReplaceScriptEditorChatController = (args: { profile: string | number, placement: string | number } | [profile: string | number, placement: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReplaceScriptEditorChatController.url(args, options),
    method: 'post',
})

ReplaceScriptEditorChatController.definition = {
    methods: ["post"],
    url: '/scripts/{profile}/chat/{placement}/replace',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Profiles\Http\Controllers\ReplaceScriptEditorChatController::__invoke
* @see domain/Profiles/src/Http/Controllers/ReplaceScriptEditorChatController.php:17
* @route '/scripts/{profile}/chat/{placement}/replace'
*/
ReplaceScriptEditorChatController.url = (args: { profile: string | number, placement: string | number } | [profile: string | number, placement: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            profile: args[0],
            placement: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        profile: args.profile,
        placement: args.placement,
    }

    return ReplaceScriptEditorChatController.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace('{placement}', parsedArgs.placement.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\ReplaceScriptEditorChatController::__invoke
* @see domain/Profiles/src/Http/Controllers/ReplaceScriptEditorChatController.php:17
* @route '/scripts/{profile}/chat/{placement}/replace'
*/
ReplaceScriptEditorChatController.post = (args: { profile: string | number, placement: string | number } | [profile: string | number, placement: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReplaceScriptEditorChatController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\ReplaceScriptEditorChatController::__invoke
* @see domain/Profiles/src/Http/Controllers/ReplaceScriptEditorChatController.php:17
* @route '/scripts/{profile}/chat/{placement}/replace'
*/
const ReplaceScriptEditorChatControllerForm = (args: { profile: string | number, placement: string | number } | [profile: string | number, placement: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ReplaceScriptEditorChatController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\ReplaceScriptEditorChatController::__invoke
* @see domain/Profiles/src/Http/Controllers/ReplaceScriptEditorChatController.php:17
* @route '/scripts/{profile}/chat/{placement}/replace'
*/
ReplaceScriptEditorChatControllerForm.post = (args: { profile: string | number, placement: string | number } | [profile: string | number, placement: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ReplaceScriptEditorChatController.url(args, options),
    method: 'post',
})

ReplaceScriptEditorChatController.form = ReplaceScriptEditorChatControllerForm

export default ReplaceScriptEditorChatController