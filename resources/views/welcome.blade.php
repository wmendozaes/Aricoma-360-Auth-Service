<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#06152e">
    <title>{{ config('app.name', 'Aricoma') }} — Muy pronto</title>
    @vite(['resources/css/coming-soon.css'])
</head>
<body>
<main class="landing">
    <div class="landing__stars" aria-hidden="true"></div>
    <section class="hero" aria-labelledby="title">
        <div class="hero__eyebrow"><span></span>Sistema en desarrollo</div>
        <div class="construction" role="img" aria-label="Ilustración animada de una laptop construyendo una experiencia web con dispositivos holográficos, código, trabajadores y conexiones IoT">
          <svg viewBox="0 0 760 500" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <defs><linearGradient id="screen" x2="0" y2="1"><stop stop-color="#103b54"/><stop offset="1" stop-color="#0b1b30"/></linearGradient><linearGradient id="device" x2="1" y2="1"><stop stop-color="#153b52"/><stop offset="1" stop-color="#0c1c30"/></linearGradient><linearGradient id="keyboard" x2="0" y2="1"><stop stop-color="#91def0"/><stop offset="1" stop-color="#315e79"/></linearGradient><linearGradient id="hologram" x2="1" y2="1"><stop stop-color="#43f1ff" stop-opacity=".4"/><stop offset="1" stop-color="#477aff" stop-opacity=".05"/></linearGradient><filter id="glow"><feGaussianBlur stdDeviation="8"/></filter></defs>
            <g fill="#38d9ff"><circle class="spark" cx="83" cy="79" r="2.5"/><circle class="spark" cx="385" cy="63" r="2"/><circle class="spark" cx="676" cy="115" r="2.5"/><circle class="spark" cx="105" cy="374" r="2"/><circle class="spark" cx="654" cy="385" r="2"/><circle class="spark" cx="331" cy="430" r="2"/></g>
            <g fill="none" stroke="#33dffc" stroke-width="1.5" stroke-dasharray="3 7" opacity=".45"><path d="m92 339 54-22 47-62m370-27 51-28 64 35m-430 202-58 28m435-8 52 25"/><circle cx="146" cy="317" r="4" fill="#50e8ff"/><circle cx="614" cy="220" r="4" fill="#50e8ff"/></g>
            <!-- transparent IoT globe under the workbench -->
            <ellipse cx="382" cy="388" rx="264" ry="76" fill="url(#hologram)" stroke="#2dc9f2" stroke-opacity=".4"/><path d="M120 388h524M174 363q208 53 416 0M174 412q208-53 416 0M382 314v146M270 327q-52 61 0 122m224-122q52 61 0 122" fill="none" stroke="#3adcf8" stroke-opacity=".28" stroke-width="1.4"/>
            <g fill="#6ff1ff"><circle cx="176" cy="382" r="4"/><circle cx="237" cy="412" r="4"/><circle cx="548" cy="384" r="4"/><circle cx="601" cy="405" r="4"/><circle cx="382" cy="449" r="4"/></g>
            <!-- floating code panes -->
            <g class="code-window code-window--left"><rect x="97" y="82" width="183" height="190" rx="11" fill="#07172a" fill-opacity=".96" stroke="#43c9ed" stroke-width="1.5"/><path d="M98 106h181" stroke="#225c76"/><circle cx="113" cy="94" r="3" fill="#ffb454"/><circle cx="123" cy="94" r="3" fill="#39ddf8"/><circle cx="133" cy="94" r="3" fill="#39ddf8"/><g fill="#6fe4f6" font-family="monospace" font-size="8.5"><text x="112" y="127">const future = {</text><text x="122" y="141">design: true,</text><text x="122" y="155">innovation: true,</text><text x="122" y="169">experience: 'new'</text><text x="112" y="183">};</text><text x="112" y="205" fill="#ffba67">function buildPage() {</text><text x="122" y="219">createInterface();</text><text x="122" y="233">connectDevices();</text><text x="112" y="247">}</text><text x="112" y="262" fill="#7a9db7">// compiling...</text></g><path class="code-cursor" d="M167 265h7" stroke="#ffc36b" stroke-width="2"/></g>
            <g class="code-window code-window--right"><rect x="510" y="91" width="158" height="105" rx="10" fill="#08182a" fill-opacity=".96" stroke="#47caed"/><path d="M511 113h156" stroke="#235c77"/><circle cx="524" cy="102" r="2.5" fill="#ffb454"/><circle cx="533" cy="102" r="2.5" fill="#39ddf8"/><circle cx="542" cy="102" r="2.5" fill="#39ddf8"/><path d="M525 128h58m-45 10h77m-77 10h52m-65 10h88m-88 10h48" stroke="#54d8ee" stroke-width="3" stroke-linecap="round"/><path d="M527 128h13m34 10h22m-63 10h16m48 10h18" stroke="#f8b95d" stroke-width="2" stroke-linecap="round"/></g>
            <!-- central holographic website monitor -->
            <g class="monitor"><rect x="218" y="157" width="326" height="183" rx="16" fill="#020b16" opacity=".55" transform="translate(0 7)"/><rect x="216" y="148" width="328" height="183" rx="15" fill="#101d2d" stroke="#70c9e5" stroke-width="2"/><rect x="226" y="158" width="308" height="163" rx="9" fill="url(#screen)" stroke="#1c7192"/>
              <g class="monitor-ui"><circle cx="241" cy="173" r="3" fill="#ffb454"/><circle cx="251" cy="173" r="3" fill="#39ddf8"/><circle cx="261" cy="173" r="3" fill="#39ddf8"/><rect x="279" y="169" width="61" height="7" rx="3" fill="#43cae7"/><rect x="448" y="169" width="25" height="6" rx="3" fill="#4585a3"/><rect x="480" y="169" width="40" height="9" rx="4" fill="#f59e0b"/><rect x="242" y="191" width="135" height="56" rx="6" fill="#12344a" stroke="#327c98"/><path d="m250 236 33-27 21 19 22-23 43 29v10H250Z" fill="#36bad8" opacity=".6"/><rect x="386" y="192" width="132" height="8" rx="4" fill="#d5eff8"/><rect x="386" y="207" width="112" height="5" rx="2" fill="#397e99"/><rect x="386" y="219" width="123" height="5" rx="2" fill="#397e99"/><rect x="386" y="233" width="53" height="15" rx="6" fill="#268fb5"/><rect x="242" y="258" width="84" height="48" rx="6" fill="#10344b" stroke="#28657e"/><rect x="336" y="258" width="84" height="48" rx="6" fill="#10344b" stroke="#28657e"/><rect x="430" y="258" width="88" height="48" rx="6" fill="#10344b" stroke="#28657e"/><circle cx="257" cy="276" r="7" fill="#38bdf8"/><path d="M270 275h42m-42 9h30m44 6 14-12 12 6 19-17m46 25v-15m12 15v-23m12 23v-19" fill="none" stroke="#48d5ef" stroke-width="2.2" stroke-linecap="round"/></g>
              <path d="M366 331v21m-45 3h90" stroke="#75c5dc" stroke-width="5" stroke-linecap="round"/><rect class="monitor-shine" x="216" y="148" width="328" height="183" rx="15" fill="none" stroke="#42e4ff" stroke-width="2"/>
            </g>
            <!-- laptop base and keyboard -->
            <g class="laptop-base"><path d="m199 339 359 0 63 46q5 5-7 7H151q-11-1-6-7Z" fill="url(#keyboard)" stroke="#a7efff" stroke-width="1.5"/><path d="m220 344 316 0 39 35H181Z" fill="#15344a" stroke="#5db8d1"/><g stroke="#69a9c2" stroke-width="1"><path d="m229 352 300 0m-317 8h334m-353 8h370m-330-15-12 24m38-24-8 24m34-24-3 24m31-24v24m32-24 4 24m31-24 9 24m28-24 13 24m20-24 17 24m15-24 20 24"/></g><path d="m315 376 104 0 13 4H302Z" fill="#78bbd1" opacity=".72"/></g>
            <!-- Holographic tablet and mobile -->
            <g class="device device--tablet"><path d="m65 290 102-24q8-2 10 7l19 82q2 8-7 10l-100 22q-8 2-10-7l-20-81q-2-7 6-9Z" fill="url(#device)" stroke="#56d7ef" stroke-width="1.5"/><circle cx="126" cy="307" r="11" fill="#37cce6"/><circle cx="126" cy="303" r="3.5" fill="#b5f7ff"/><path d="M119 313q1-7 7-7t7 7m-31 15 47-10m-43 19 36-8" fill="none" stroke="#7ddff1" stroke-width="2" stroke-linecap="round"/><rect x="101" y="346" width="58" height="7" rx="4" fill="#ff9d61" transform="rotate(-12 101 346)"/></g>
            <g class="device device--phone"><path d="m588 278 48 10q8 2 6 10l-18 93q-2 8-10 6l-47-11q-8-2-6-10l18-92q1-8 9-6Z" fill="#0b1e31" stroke="#80d9f0" stroke-width="2"/><path d="m594 290 36 8-15 77-36-9Z" fill="url(#device)"/><circle cx="610" cy="312" r="8" fill="#32c5e3"/><circle cx="610" cy="309" r="3" fill="#b5f7ff"/><path d="M604 318q1-5 6-5t6 5m-17 14 23 5m-25 3 20 5" fill="none" stroke="#b9eefa" stroke-width="2" stroke-linecap="round"/><rect x="596" y="351" width="32" height="6" rx="3" fill="#ff9d61" transform="rotate(12 596 351)"/></g>
            <!-- two tiny engineers working on animated gears -->
            <g class="gear gear--one" transform="translate(178 406)"><circle r="24" fill="#123a56" stroke="#52d7ee" stroke-width="7" stroke-dasharray="9 5"/><circle r="9" fill="#07182c" stroke="#9aefff" stroke-width="3"/><path d="M-34 0h8m52 0h8M0-34v8m0 52v8" stroke="#65e4fa" stroke-width="5" stroke-linecap="round"/></g>
            <g class="gear gear--two" transform="translate(570 420) scale(.72)"><circle r="24" fill="#123a56" stroke="#a38cff" stroke-width="7" stroke-dasharray="9 5"/><circle r="9" fill="#07182c" stroke="#d2c5ff" stroke-width="3"/><path d="M-34 0h8m52 0h8M0-34v8m0 52v8" stroke="#b8a7ff" stroke-width="5" stroke-linecap="round"/></g>
            <g class="engineer" transform="translate(133 416)"><circle cy="-20" r="8" fill="#d8a781"/><path d="M-10-23q2-13 20-6l2 7Z" fill="#f59e0b" stroke="#ffe19a"/><path d="M-12-4h24l5 25h-34Z" fill="#1686a3" stroke="#67d7e5"/><path d="m-6 2-18-11m27 11 20-13" fill="none" stroke="#d8a781" stroke-width="5" stroke-linecap="round"/><g class="engineer-tool"><path d="M21-20v23m-8-23h16m-16 23h16" fill="none" stroke="#e2e8f0" stroke-width="3" stroke-linecap="round"/></g><path d="m-5 21-4 15m16-15 5 15" stroke="#d9e8f5" stroke-width="5" stroke-linecap="round"/></g>
            <g class="engineer engineer--right" transform="translate(609 436) scale(.78)"><circle cy="-20" r="8" fill="#d8a781"/><path d="M-10-23q2-13 20-6l2 7Z" fill="#f59e0b" stroke="#ffe19a"/><path d="M-12-4h24l5 25h-34Z" fill="#2563a4" stroke="#67b8e0"/><path d="m-6 2-18-11m27 11 20-13" fill="none" stroke="#d8a781" stroke-width="5" stroke-linecap="round"/><g class="engineer-tool engineer-tool--reverse"><path d="M21-20v23m-8-23h16m-16 23h16" fill="none" stroke="#e2e8f0" stroke-width="3" stroke-linecap="round"/></g><path d="m-5 21-4 15m16-15 5 15" stroke="#d9e8f5" stroke-width="5" stroke-linecap="round"/></g>
            <g class="status"><rect x="246" y="405" width="38" height="39" rx="8" fill="#0c2a3e" stroke="#37d1ee"/><path d="m257 425 6 6 11-14" fill="none" stroke="#ffbd64" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/><rect x="484" y="402" width="38" height="38" rx="8" fill="#0c2a3e" stroke="#37d1ee"/><circle cx="503" cy="421" r="8" fill="none" stroke="#51dff8" stroke-width="3"/><circle cx="503" cy="421" r="2.5" fill="#51dff8"/></g>
          </svg>
        </div>
        <div class="hero__copy">
            <h1 id="title">Construyendo el<br><span>futuro digital.</span></h1>
            <p>Estamos desarrollando una nueva experiencia.<br>La innovación está en proceso.</p>
            <div class="progress" role="group" aria-label="Compilando experiencia digital">
                <div class="progress__track" aria-hidden="true"><span></span></div>
                <div class="progress__label"><i aria-hidden="true"></i>Compilando experiencia digital...</div>
            </div>
        </div>
    </section>
</main>
</body>
</html>
