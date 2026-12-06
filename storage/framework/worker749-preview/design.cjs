const fs = require('node:fs');
const { chromium } = require('playwright');
const root = 'docs/designs/sidebar-and-user-menu';
const boards = Object.fromEntries(fs.readdirSync(root).filter(name=>name.endsWith('.dc.html')).map(name=>[name.split('.')[0],fs.readFileSync(`${root}/${name}`,'utf8')]));
(async()=>{
    const browser = await chromium.launch({channel:'chrome',headless:true});
    const page = await browser.newPage({viewport:{width:1280,height:720}});
    for (const [name, props, width] of [['Main',{},1280],['MenuOpen',{},1280],['Collapsed',{},1280],['MenuOpenDark',{},1280],['MenuOpenCollapsed',{},1280],['TopbarCompare',{},1280],['ProjectsDialog',{dark:true},540],['ProjectsStates',{},1280],['ProjectsMark',{},1280],['Icons',{},1280]]) {
        await page.setContent('<!doctype html><meta charset="utf-8"><div id="board"></div>');
        await page.setViewportSize({width,height:720});
        await page.evaluate(({name,props,boards})=>{
            class DCLogic { constructor(props){this.props=props;this.state={};} setState(){} }
            const expression=(raw,scope)=>{
                const code=raw?.match(/^\{\{\s*(.*?)\s*\}\}$/)?.[1];
                if (!code) return raw;
                const names=Object.keys(scope); const values=Object.values(scope);
                return new Function(...names, `return (${code})`)(...values);
            };
            const format=(text,scope)=>text.replaceAll(/\{\{(.*?)\}\}/g,(match,code)=>String(expression(match,scope) ?? ''));
            const render=(nodes,scope)=>{
                const output=document.createDocumentFragment();
                for(const node of nodes){
                    if(node.nodeType===Node.TEXT_NODE){output.append(format(node.textContent,scope));continue;}
                    if(!(node instanceof Element)) continue;
                    if(node.localName==='sc-if'){
                        if(expression(node.getAttribute('value'),scope)) output.append(render(node.childNodes,scope));
                        continue;
                    }
                    if(node.localName==='sc-for'){
                        const items=expression(node.getAttribute('list'),scope);
                        for(const item of items ?? []) output.append(render(node.childNodes,{...scope,[node.getAttribute('as')]:item}));
                        continue;
                    }
                    if(node.localName==='dc-import'){
                        const attributes=Object.fromEntries([...node.attributes].filter(({name})=>name!=='name'&&!name.startsWith('hint-')).map(({name,value})=>[name.replace(/-([a-z])/g,(_,letter)=>letter.toUpperCase()),expression(value,scope)]));
                        output.append(board(node.getAttribute('name'),attributes)); continue;
                    }
                    if(node.localName==='helmet') {document.head.append(render(node.childNodes,scope));continue;}
                    const clone=node.cloneNode(false);
                    for(const {name,value} of node.attributes){
                        if(name.startsWith('on')) {clone.removeAttribute(name);continue;}
                        const fixed=format(value,scope);
                        clone.setAttribute(name,fixed);
                    }
                    clone.append(render(node.childNodes,scope));output.append(clone);
                }
                return output;
            };
            const board=(key,props)=>{
                const reference=new DOMParser().parseFromString(boards[key],'text/html');
                const script=reference.querySelector('[data-dc-script]');
                const defaults=Object.fromEntries(Object.entries(JSON.parse(script.dataset.props)).filter(([,v])=>'default' in v).map(([k,v])=>[k,v.default]));
                const instance=new (new Function('DCLogic', `${script.textContent}\nreturn Component;`)(DCLogic))({...defaults,...props});
                return render(reference.querySelector('x-dc').childNodes,instance.renderVals());
            };
            document.querySelector('#board').append(board(name,props));
        },{name,props,boards});
        await page.screenshot({path:`/tmp/worker749-design-${name}.png`});
        console.log('Rendered ' + name);
    }
    await browser.close();
})().catch(error=>{console.error(error);process.exit(1);});
