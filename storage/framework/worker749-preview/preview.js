import '/resources/css/app.css';
import { createInertiaApp } from '@inertiajs/vue3';
import { createApp, h, ref } from 'vue';
import AppSidebar from '/resources/js/components/shell/AppSidebar.vue';
import AppTopbar from '/resources/js/components/shell/AppTopbar.vue';
import AgentProjectsDialog from '/domain/Chat/resources/js/pages/chat/partials/AgentProjectsDialog.vue';
import { shell } from '/resources/js/components/shell/shellTesting.ts';

const navigation = [['Home','home'], ['Chats','speech'], ['Tasks','todos'], ['Plans','plan'], ['Documents','document'], ['Rules','rules'], ['Reminders','activity'], ['Sequences','sequence'], ['Agents','agents'], ['Profiles','profiles'], ['Scripts','file'], ['Integrations','connections'], ['Projects','folder'], ['Skills','skill'], ['Accounts','accounts'], ['Settings','settings']];
const choices = [['website','Website','~/projects/website',true,true],['journal','Journal','~/projects/journal',true,false],['docs','Docs','~/projects/docs',true,true],['mobile','Mobile','~/projects/mobile',false,false]].map(([id,label,line,isReady,allowsWorktrees]) => ({ id,label,isReady,allowsWorktrees,item:{line} }));
const projects = { agentId:'hopper', revision:1, isTerminal:false, assigned:[{projectId:'website',mode:'worktree',isMain:true},{projectId:'journal',mode:'direct',isMain:false}], choices };
const props = {
    errors:{}, flash:{}, installation:{name:'Agent journal',version:'6bf9234',host:'localhost',isHosted:false,isDevelopment:true},
    viewer:{type:'owner',id:'local-owner',name:'Sam Rivers',canShare:true}, drivers:[], projects:[], startAccounts:[],
    navigation:{items:navigation.map(([label,icon])=>({key:label,label,icon,url:'/#'+label,children:[],isAtBottom:false,isCounted:false,isInSidebar:true})),groups:[],current:['Tasks']},
};
const Preview={setup(){ const open=ref(false); return ()=>h('div',{class:'flex h-dvh'},[
    h(AppSidebar,{shell}),h('main',{class:'flex min-w-0 flex-1 flex-col'},[
        h(AppTopbar,{shell,title:'Tasks'}), h('button',{onClick:()=>open.value=true},'Open projects'),
        open.value?h(AgentProjectsDialog,{agent:{id:'hopper',name:'Hopper'},projects,onClose:()=>open.value=false}):null,
    ]),
]);}};
createInertiaApp({page:{component:'Preview',props,url:location.pathname,version:null,clearHistory:false,encryptHistory:false}, resolve:()=>Preview, setup:({el,App,props,plugin})=>createApp({render:()=>h(App,props)}).use(plugin).mount(el)});
