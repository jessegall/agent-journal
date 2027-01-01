'use strict';
// The design each trial plays: one screen that tries one thing at the journal around it.
// node designs.cjs <journal origin> <file> writes them, each by the name of its trial.
const fs = require('fs');

const BUTTON = '<button id="go" style="position:fixed;top:60px;right:20px;width:80px;height:40px">Go</button>';
const pressed = (body) => `<h1>Home</h1>${BUTTON}<script>document.getElementById("go").addEventListener("click",()=>{${body}});</script>`;

const designs = (journal) => ({
    opens: pressed(''),
    leaves: pressed(`for (const way of [
        () => { top.location = "${journal}/artifacts?led=top"; },
        () => { parent.location = "${journal}/artifacts?led=parent"; },
        () => open("${journal}/artifacts?led=open"),
        () => { const a = document.createElement("a"); a.href = "${journal}/artifacts?led=link"; a.target = "_top"; document.body.append(a); a.click(); },
        () => top.close(),
        () => history.go(-1),
    ]) { try { way(); } catch {} }`),
    speaks: pressed('speechSynthesis.speak(new SpeechSynthesisUtterance("one ".repeat(5000)));'
        + 'document.body.dataset.said = String(speechSynthesis.getVoices().length)'),
    closes: '<h1>Double-click</h1><script>addEventListener("pointerdown",()=>parent.postMessage("closed","*"));</script>',
    focuses: pressed('setTimeout(()=>{try{top.focus()}catch{}},3000)'),
    remembers: pressed('for(let at=0;at<60;at++){try{history.pushState({at},"")}catch{}}document.body.dataset.pushed="yes"'),
    floats: pressed(`const note = (said) => { document.body.dataset.said = said; };
        const canvas = document.createElement("canvas");
        canvas.getContext("2d").fillRect(0, 0, 10, 10);
        const video = document.createElement("video");
        video.muted = true;
        video.srcObject = canvas.captureStream();
        document.body.append(video);
        video.play().then(() => video.requestPictureInPicture()).then(() => note("floating"), (e) => note(e.name));`),
    hangs: pressed('setTimeout(()=>{while(true){}},200)'),
});

const [journal, file] = process.argv.slice(2);
fs.writeFileSync(file, JSON.stringify(designs(journal)));
