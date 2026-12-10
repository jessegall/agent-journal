import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Profiles\Http\Controllers\StartScriptEditorChatController::__invoke
* @see domain/Profiles/src/Http/Controllers/StartScriptEditorChatController.php:20
* @route '/scripts/{profile}/chat/start'
*/
const StartScriptEditorChatController = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StartScriptEditorChatController.url(args, options),
    method: 'post',
})

StartScriptEditorChatController.definition = {
    methods: ["post"],
    url: '/scripts/{profile}/chat/start',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Profiles\Http\Controllers\StartScriptEditorChatController::__invoke
* @see domain/Profiles/src/Http/Controllers/StartScriptEditorChatController.php:20
* @route '/scripts/{profile}/chat/start'
*/
StartScriptEditorChatController.url = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { profile: args }
    }

    if (Array.isArray(args)) {
        args = {
            profile: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        profile: args.profile,
    }

    return StartScriptEditorChatController.definition.url
            .replace('{profile}', parsedArgs.profile.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\StartScriptEditorChatController::__invoke
* @see domain/Profiles/src/Http/Controllers/StartScriptEditorChatController.php:20
* @route '/scripts/{profile}/chat/start'
*/
StartScriptEditorChatController.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StartScriptEditorChatController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\StartScriptEditorChatController::__invoke
* @see domain/Profiles/src/Http/Controllers/StartScriptEditorChatController.php:20
* @route '/scripts/{profile}/chat/start'
*/
const StartScriptEditorChatControllerForm = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: StartScriptEditorChatController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\StartScriptEditorChatController::__invoke
* @see domain/Profiles/src/Http/Controllers/StartScriptEditorChatController.php:20
* @route '/scripts/{profile}/chat/start'
*/
StartScriptEditorChatControllerForm.post = (args: { profile: string | number } | [profile: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: StartScriptEditorChatController.url(args, options),
    method: 'post',
})

StartScriptEditorChatController.form = StartScriptEditorChatControllerForm

export default StartScriptEditorChatController