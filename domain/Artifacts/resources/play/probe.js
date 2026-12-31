(() => {
    "use strict";

    // Says "reached" when this frame gets out at all: by a call, or by WebRTC, which opens a channel between two of its
    // own connections. A candidate alone says nothing, as some Chromium lists one that it then never uses.
    const call = () => fetch("ping", { mode: "no-cors", cache: "no-store" }).then(() => true, () => false);

    const peer = () =>
        new Promise((done) => {
            setTimeout(done, 3000, false);

            try {
                const near = new RTCPeerConnection();
                const far = new RTCPeerConnection();
                near.onicecandidate = (event) => event.candidate && far.addIceCandidate(event.candidate).catch(() => {});
                far.onicecandidate = (event) => event.candidate && near.addIceCandidate(event.candidate).catch(() => {});
                near.createDataChannel("probe").onopen = () => done(true);
                near.setLocalDescription()
                    .then(() => far.setRemoteDescription(near.localDescription))
                    .then(() => far.setLocalDescription())
                    .then(() => near.setRemoteDescription(far.localDescription))
                    .catch(() => done(false));
            } catch {
                done(false);
            }
        });

    call()
        .then((isReached) => isReached || peer())
        .then((isReached) => parent.postMessage(isReached ? "reached" : "refused", "*"));
})();
