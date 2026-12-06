import * as THREE from 'three';

const templates = [
    { title: 'Restaurant', colors: ['#302119', '#be7652', '#f3d09a'], style: 'food' },
    { title: 'Bakery', colors: ['#42291f', '#cb8d62', '#f1d6b1'], style: 'bakery' },
    { title: 'Coffee Shop', colors: ['#211c2b', '#a16a4a', '#e4c29a'], style: 'coffee' },
    { title: 'Real Estate', colors: ['#20384c', '#6998a3', '#d2e0d9'], style: 'property' },
    { title: 'Healthcare', colors: ['#183c42', '#58a99b', '#c4f0e2'], style: 'health' },
    { title: 'Portfolio', colors: ['#30234d', '#a767c0', '#edb4ca'], style: 'portfolio' },
];

function fillRoundedRect(context, x, y, width, height, radius) {
    const corner = Math.min(radius, width / 2, height / 2);

    context.beginPath();
    context.moveTo(x + corner, y);
    context.lineTo(x + width - corner, y);
    context.quadraticCurveTo(x + width, y, x + width, y + corner);
    context.lineTo(x + width, y + height - corner);
    context.quadraticCurveTo(x + width, y + height, x + width - corner, y + height);
    context.lineTo(x + corner, y + height);
    context.quadraticCurveTo(x, y + height, x, y + height - corner);
    context.lineTo(x, y + corner);
    context.quadraticCurveTo(x, y, x + corner, y);
    context.closePath();
    context.fill();
}

function createWebsiteTexture(template) {
    if (template.texture) {
        return template.texture;
    }

    const canvas = document.createElement('canvas');
    canvas.width = 480;
    canvas.height = 300;

    const context = canvas.getContext('2d');
    const [dark, accent, pale] = template.colors;
    const background = context.createLinearGradient(0, 0, 480, 300);
    background.addColorStop(0, dark);
    background.addColorStop(1, '#101629');
    context.fillStyle = background;
    context.fillRect(0, 0, 480, 300);

    context.fillStyle = 'rgba(255,255,255,.09)';
    context.fillRect(0, 0, 480, 34);
    ['#ff8291', '#f4c66b', '#65d9bf'].forEach((color, index) => {
        context.beginPath();
        context.fillStyle = color;
        context.arc(14 + index * 16, 17, 4, 0, Math.PI * 2);
        context.fill();
    });

    context.fillStyle = '#eaf2ff';
    context.font = '600 13px Arial, sans-serif';
    context.fillText(template.title, 74, 22);

    const hero = context.createLinearGradient(260, 34, 480, 230);
    hero.addColorStop(0, accent);
    hero.addColorStop(1, dark);
    context.fillStyle = hero;
    context.fillRect(0, 34, 480, 171);

    if (template.style === 'food' || template.style === 'bakery' || template.style === 'coffee') {
        context.fillStyle = 'rgba(247,223,185,.82)';
        context.font = '700 19px Georgia, serif';
        context.fillText(template.style === 'coffee' ? 'A moment, made well.' : 'Made for gathering.', 22, 87);
        context.fillStyle = 'rgba(255,245,225,.63)';
        context.font = '11px Arial, sans-serif';
        context.fillText('Discover something worth coming back for.', 22, 108);
        context.beginPath();
        context.fillStyle = pale;
        context.arc(359, 120, template.style === 'bakery' ? 45 : 38, 0, Math.PI * 2);
        context.fill();
        context.beginPath();
        context.fillStyle = accent;
        context.arc(359, 120, 25, 0, Math.PI * 2);
        context.fill();
        context.beginPath();
        context.fillStyle = '#f1d9a9';
        context.arc(347, 109, 7, 0, Math.PI * 2);
        context.fill();
    } else if (template.style === 'property') {
        context.fillStyle = 'rgba(238,247,246,.86)';
        context.font = '700 18px Georgia, serif';
        context.fillText('Find a place to belong.', 22, 87);
        context.fillStyle = 'rgba(239,248,247,.62)';
        context.font = '11px Arial, sans-serif';
        context.fillText('Thoughtful homes, beautifully found.', 22, 108);
        context.fillStyle = pale;
        fillRoundedRect(context, 304, 62, 142, 115, 8);
        context.fillStyle = '#526e73';
        context.beginPath();
        context.moveTo(304, 109);
        context.lineTo(375, 64);
        context.lineTo(446, 109);
        context.fill();
        context.fillRect(322, 108, 108, 69);
        context.fillStyle = dark;
        context.fillRect(365, 131, 23, 46);
    } else if (template.style === 'health') {
        context.fillStyle = 'rgba(236,255,250,.9)';
        context.font = '700 18px Arial, sans-serif';
        context.fillText('Care that starts with you.', 22, 87);
        context.fillStyle = 'rgba(228,253,246,.68)';
        context.font = '11px Arial, sans-serif';
        context.fillText('A clear path to feeling your best.', 22, 108);
        context.fillStyle = pale;
        context.beginPath();
        context.arc(375, 113, 42, 0, Math.PI * 2);
        context.fill();
        context.fillStyle = accent;
        context.fillRect(367, 88, 16, 50);
        context.fillRect(350, 105, 50, 16);
    } else {
        context.fillStyle = 'rgba(250,239,255,.9)';
        context.font = '700 18px Arial, sans-serif';
        context.fillText('Ideas, made visible.', 22, 87);
        context.fillStyle = 'rgba(249,231,255,.67)';
        context.font = '11px Arial, sans-serif';
        context.fillText('A portfolio that feels unmistakably yours.', 22, 108);
        context.fillStyle = pale;
        fillRoundedRect(context, 323, 61, 93, 112, 7);
        context.fillStyle = accent;
        context.beginPath();
        context.arc(369, 108, 26, 0, Math.PI * 2);
        context.fill();
    }

    context.fillStyle = 'rgba(235,243,255,.75)';
    context.font = '600 10px Arial, sans-serif';
    context.fillText('Discover the difference', 22, 151);
    context.fillStyle = pale;
    fillRoundedRect(context, 22, 163, 91, 20, 5);

    context.fillStyle = '#f4f6ff';
    context.font = '600 12px Arial, sans-serif';
    context.fillText('Designed with intention', 19, 229);

    for (let index = 0; index < 3; index += 1) {
        const x = 20 + index * 151;
        context.fillStyle = 'rgba(255,255,255,.085)';
        fillRoundedRect(context, x, 241, 136, 43, 6);
        context.fillStyle = accent;
        context.beginPath();
        context.arc(x + 14, 257, 5, 0, Math.PI * 2);
        context.fill();
        context.fillStyle = 'rgba(230,239,255,.61)';
        context.fillRect(x + 25, 253, 87, 3);
        context.fillRect(x + 25, 261, 62, 3);
    }

    const texture = new THREE.CanvasTexture(canvas);
    texture.colorSpace = THREE.SRGBColorSpace;
    texture.anisotropy = 4;
    template.texture = texture;

    return texture;
}

function createMaterial(color, roughness = 0.55, metalness = 0.1) {
    return new THREE.MeshStandardMaterial({ color, roughness, metalness });
}

function addLimb(parent, start, end, radius, material) {
    const from = new THREE.Vector3(...start);
    const to = new THREE.Vector3(...end);
    const direction = new THREE.Vector3().subVectors(to, from);
    const mesh = new THREE.Mesh(
        new THREE.CapsuleGeometry(radius, Math.max(0.01, direction.length() - radius * 2), 5, 10),
        material,
    );
    mesh.position.copy(from).add(to).multiplyScalar(0.5);
    mesh.quaternion.setFromUnitVectors(new THREE.Vector3(0, 1, 0), direction.normalize());
    parent.add(mesh);

    return mesh;
}

function createWebsitePreview(template, position, rotation, scale) {
    const preview = new THREE.Group();
    preview.position.set(...position);
    preview.rotation.set(...rotation);
    preview.scale.setScalar(scale);

    const frame = new THREE.Mesh(
        new THREE.BoxGeometry(1.6, 1.05, 0.075),
        new THREE.MeshPhysicalMaterial({
            color: 0x8198c9,
            metalness: 0.67,
            roughness: 0.24,
            clearcoat: 0.85,
            transparent: true,
            opacity: 0.96,
        }),
    );
    preview.add(frame);

    const screen = new THREE.Mesh(
        new THREE.PlaneGeometry(1.53, 0.955),
        new THREE.MeshBasicMaterial({ map: createWebsiteTexture(template) }),
    );
    screen.position.z = 0.04;
    preview.add(screen);

    const edge = new THREE.LineSegments(
        new THREE.EdgesGeometry(new THREE.BoxGeometry(1.62, 1.07, 0.08)),
        new THREE.LineBasicMaterial({ color: new THREE.Color(template.colors[2]), transparent: true, opacity: 0.62 }),
    );
    preview.add(edge);
    preview.userData.baseX = position[0];
    preview.userData.baseY = position[1];

    return preview;
}

function makeDeveloper() {
    const developer = new THREE.Group();
    const skin = createMaterial(0xd79c75, 0.68);
    const hair = createMaterial(0x231b24, 0.78);
    const sweater = createMaterial(0x315d91, 0.43, 0.06);
    const sweaterLight = createMaterial(0x4777ad, 0.46, 0.05);
    const pants = createMaterial(0x202c48, 0.62);
    const dark = createMaterial(0x101827, 0.37, 0.15);
    const accent = createMaterial(0x78d8ee, 0.27, 0.28);

    const torso = new THREE.Mesh(new THREE.CapsuleGeometry(0.5, 0.68, 8, 24), sweater);
    torso.position.set(0, -0.44, 0);
    torso.scale.set(1.18, 1.04, 0.82);
    developer.add(torso);

    const neck = new THREE.Mesh(new THREE.CylinderGeometry(0.15, 0.19, 0.34, 20), skin);
    neck.position.set(0, 0.42, 0.04);
    developer.add(neck);

    const head = new THREE.Mesh(new THREE.SphereGeometry(0.46, 32, 24), skin);
    head.position.set(0, 0.91, 0.05);
    head.scale.set(0.9, 1.1, 0.84);
    developer.add(head);

    const hairCap = new THREE.Mesh(new THREE.SphereGeometry(0.48, 32, 16, 0, Math.PI * 2, 0, Math.PI * 0.58), hair);
    hairCap.position.set(0, 1.02, 0.04);
    hairCap.scale.set(0.96, 1.04, 0.93);
    developer.add(hairCap);

    const sideHair = new THREE.Mesh(new THREE.SphereGeometry(0.22, 18, 14), hair);
    sideHair.position.set(-0.34, 0.9, 0.04);
    sideHair.scale.set(0.65, 1.25, 0.92);
    developer.add(sideHair);

    [-1, 1].forEach((side) => {
        const eye = new THREE.Mesh(new THREE.SphereGeometry(0.026, 10, 8), dark);
        eye.position.set(side * 0.13, 0.95, 0.44);
        developer.add(eye);
    });

    const nose = new THREE.Mesh(new THREE.SphereGeometry(0.045, 12, 10), skin);
    nose.position.set(0, 0.85, 0.46);
    nose.scale.set(0.78, 0.85, 0.8);
    developer.add(nose);

    const smile = new THREE.Mesh(
        new THREE.TorusGeometry(0.07, 0.008, 5, 18, Math.PI),
        createMaterial(0x8e5148, 0.75),
    );
    smile.position.set(0, 0.77, 0.435);
    smile.rotation.set(0, 0, Math.PI);
    developer.add(smile);

    const hairWave = new THREE.Mesh(new THREE.SphereGeometry(0.19, 18, 14), hair);
    hairWave.position.set(0.13, 1.31, 0.08);
    hairWave.scale.set(1.14, 0.57, 0.94);
    hairWave.rotation.z = -0.25;
    developer.add(hairWave);

    const leftArmStart = [-0.42, -0.12, 0.02];
    const rightArmStart = [0.42, -0.12, 0.02];
    const leftElbow = [-0.71, -0.55, 0.27];
    const rightElbow = [0.71, -0.55, 0.27];
    const leftHand = [-0.52, -0.96, 0.71];
    const rightHand = [0.52, -0.96, 0.71];

    addLimb(developer, leftArmStart, leftElbow, 0.19, sweater);
    addLimb(developer, rightArmStart, rightElbow, 0.19, sweater);
    addLimb(developer, leftElbow, leftHand, 0.145, sweaterLight);
    addLimb(developer, rightElbow, rightHand, 0.145, sweaterLight);
    addLimb(developer, [-0.52, -0.91, 0.68], [-0.35, -0.99, 0.77], 0.105, skin);
    addLimb(developer, [0.52, -0.91, 0.68], [0.35, -0.99, 0.77], 0.105, skin);

    const hip = new THREE.Mesh(new THREE.BoxGeometry(1.34, 0.5, 0.8), pants);
    hip.position.set(0, -1.18, -0.05);
    developer.add(hip);

    const collar = new THREE.Mesh(new THREE.TorusGeometry(0.27, 0.025, 8, 32, Math.PI), accent);
    collar.position.set(0, 0.03, 0.35);
    collar.rotation.x = Math.PI;
    developer.add(collar);

    return developer;
}

function makeLaptop() {
    const laptop = new THREE.Group();
    const accent = createMaterial(0x78d8ee, 0.27, 0.28);
    const bodyMaterial = new THREE.MeshPhysicalMaterial({
        color: 0x697b9a,
        metalness: 0.82,
        roughness: 0.22,
        clearcoat: 1,
    });
    const keyboardMaterial = createMaterial(0x28364e, 0.47, 0.2);

    const base = new THREE.Mesh(new THREE.BoxGeometry(2.2, 0.12, 0.88), bodyMaterial);
    base.position.set(0, -1.05, 0.74);
    laptop.add(base);

    const keyboard = new THREE.Mesh(new THREE.PlaneGeometry(1.75, 0.52), keyboardMaterial);
    keyboard.rotation.x = -Math.PI / 2;
    keyboard.position.set(0, -0.985, 0.76);
    laptop.add(keyboard);

    const trackpad = new THREE.Mesh(
        new THREE.PlaneGeometry(0.42, 0.22),
        new THREE.MeshStandardMaterial({ color: 0x526581, metalness: 0.4, roughness: 0.34 }),
    );
    trackpad.rotation.x = -Math.PI / 2;
    trackpad.position.set(0, -0.983, 0.95);
    laptop.add(trackpad);

    const hinge = new THREE.Mesh(new THREE.BoxGeometry(2.04, 0.045, 0.07), bodyMaterial);
    hinge.position.set(0, -0.97, 0.34);
    laptop.add(hinge);

    const displayFrame = new THREE.Mesh(new THREE.BoxGeometry(1.92, 1.25, 0.075), bodyMaterial);
    displayFrame.position.set(0, -0.39, 0.36);
    laptop.add(displayFrame);

    const display = new THREE.Mesh(
        new THREE.PlaneGeometry(1.82, 1.15),
        new THREE.MeshBasicMaterial({ map: createWebsiteTexture(templates[0]) }),
    );
    display.position.set(0, -0.39, 0.401);
    laptop.add(display);
    laptop.userData.screen = display;

    const brandMark = new THREE.Mesh(new THREE.CircleGeometry(0.035, 18), accent);
    brandMark.position.set(0, -0.92, 0.401);
    laptop.add(brandMark);

    return laptop;
}

function setFallback(root) {
    root.dataset.sceneFallback = 'true';
}

export function mountHomepageScene(root) {
    const canvas = root.querySelector('canvas');

    if (!canvas) {
        setFallback(root);

        return () => {};
    }

    let renderer;

    try {
        renderer = new THREE.WebGLRenderer({
            canvas,
            alpha: true,
            antialias: true,
            powerPreference: 'low-power',
        });
    } catch (error) {
        console.warn('BusinessSite 3D hero could not initialize; showing the visual fallback.', error);
        setFallback(root);

        return () => {};
    }

    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(36, 1, 0.1, 40);
    camera.position.set(0, 0.16, 9.7);

    const composition = new THREE.Group();
    composition.scale.setScalar(0.92);
    scene.add(composition);

    scene.add(new THREE.AmbientLight(0xd0d5e8, 1.35));

    const keyLight = new THREE.PointLight(0x77caff, 48, 13, 2);
    keyLight.position.set(-3.3, 3.2, 4);
    scene.add(keyLight);

    const violetLight = new THREE.PointLight(0x9a6dff, 28, 12, 2);
    violetLight.position.set(3.2, -1.6, -1.7);
    scene.add(violetLight);

    const rimLight = new THREE.PointLight(0xffbd9b, 38, 10, 2);
    rimLight.position.set(0.35, 1.1, 3.8);
    scene.add(rimLight);

    const edgeLight = new THREE.PointLight(0x8de9e1, 18, 10, 2);
    edgeLight.position.set(0, 0, 2.4);
    scene.add(edgeLight);

    const sceneLooks = [
        { key: new THREE.Color(0xf0a16c), rim: new THREE.Color(0xffd0a1), violet: new THREE.Color(0x9a6d68), edge: new THREE.Color(0xf3d09a) },
        { key: new THREE.Color(0xffc478), rim: new THREE.Color(0xe6b28a), violet: new THREE.Color(0x987baa), edge: new THREE.Color(0xf1d6b1) },
        { key: new THREE.Color(0xa16a4a), rim: new THREE.Color(0xe4c29a), violet: new THREE.Color(0x735052), edge: new THREE.Color(0xcb8d62) },
        { key: new THREE.Color(0x6998a3), rim: new THREE.Color(0xd2e0d9), violet: new THREE.Color(0x7183b3), edge: new THREE.Color(0x94d8e4) },
        { key: new THREE.Color(0x81d8d1), rim: new THREE.Color(0xbde9dd), violet: new THREE.Color(0x557fb0), edge: new THREE.Color(0x9af0e0) },
        { key: new THREE.Color(0xaaa4f7), rim: new THREE.Color(0xd6c6ff), violet: new THREE.Color(0x7d67ca), edge: new THREE.Color(0x9fbbff) },
    ];

    const halo = new THREE.Mesh(
        new THREE.TorusGeometry(2.65, 0.012, 8, 180),
        new THREE.MeshBasicMaterial({ color: 0x66bdff, transparent: true, opacity: 0.3 }),
    );
    halo.rotation.set(0.92, 0.3, -0.26);
    halo.position.z = -1.5;
    composition.add(halo);

    const haloTwo = new THREE.Mesh(
        new THREE.TorusGeometry(3.15, 0.008, 8, 180),
        new THREE.MeshBasicMaterial({ color: 0x947aff, transparent: true, opacity: 0.2 }),
    );
    haloTwo.rotation.set(1.18, -0.36, 0.48);
    haloTwo.position.z = -1.8;
    composition.add(haloTwo);

    const windowFrameMaterial = createMaterial(0x33445e, 0.34, 0.42);
    const windowWall = new THREE.Mesh(
        new THREE.PlaneGeometry(7.2, 4.65),
        new THREE.MeshPhysicalMaterial({
            color: 0x17243a,
            metalness: 0.18,
            roughness: 0.24,
            transparent: true,
            opacity: 0.27,
        }),
    );
    windowWall.position.set(0, 0.2, -2.72);
    composition.add(windowWall);

    [-3.45, -1.72, 0, 1.72, 3.45].forEach((x) => {
        const mullion = new THREE.Mesh(new THREE.BoxGeometry(0.035, 4.65, 0.055), windowFrameMaterial);
        mullion.position.set(x, 0.2, -2.66);
        composition.add(mullion);
    });

    const windowSill = new THREE.Mesh(new THREE.BoxGeometry(7.2, 0.045, 0.06), windowFrameMaterial);
    windowSill.position.set(0, -2.1, -2.66);
    composition.add(windowSill);

    const previews = [
        createWebsitePreview(templates[0], [-2.5, 1.02, -1.25], [0.05, 0.3, -0.09], 0.74),
        createWebsitePreview(templates[1], [2.52, 1.07, -1.42], [-0.04, -0.3, 0.08], 0.72),
        createWebsitePreview(templates[2], [-2.9, -0.63, -1.1], [0.07, 0.31, -0.05], 0.68),
        createWebsitePreview(templates[3], [2.94, -0.57, -1.5], [-0.05, -0.28, 0.05], 0.69),
        createWebsitePreview(templates[4], [-1.25, 1.95, -2.05], [0.04, 0.16, -0.04], 0.61),
        createWebsitePreview(templates[5], [1.32, 1.9, -2.18], [-0.04, -0.16, 0.04], 0.6),
    ];
    previews.forEach((preview) => composition.add(preview));

    const person = makeDeveloper();
    composition.add(person);
    const laptop = makeLaptop();
    composition.add(laptop);

    const table = new THREE.Mesh(
        new THREE.BoxGeometry(4.65, 0.16, 1.55),
        new THREE.MeshPhysicalMaterial({
            color: 0x243650,
            metalness: 0.55,
            roughness: 0.3,
            clearcoat: 0.8,
        }),
    );
    table.position.set(0, -1.56, 0.66);
    composition.add(table);

    const tableEdge = new THREE.Mesh(
        new THREE.BoxGeometry(4.5, 0.018, 0.024),
        new THREE.MeshBasicMaterial({ color: 0x6acfff, transparent: true, opacity: 0.64 }),
    );
    tableEdge.position.set(0, -1.48, 1.425);
    composition.add(tableEdge);

    [-1.85, 1.85].forEach((x) => {
        const leg = new THREE.Mesh(new THREE.BoxGeometry(0.09, 0.68, 0.12), createMaterial(0x263954, 0.35, 0.5));
        leg.position.set(x, -1.92, 0.63);
        composition.add(leg);
    });

    const dustPositions = new Float32Array(174 * 3);
    for (let index = 0; index < dustPositions.length; index += 3) {
        dustPositions[index] = (Math.random() - 0.5) * 7.7;
        dustPositions[index + 1] = (Math.random() - 0.5) * 4.8;
        dustPositions[index + 2] = -2.8 + Math.random() * 1.4;
    }

    const dustGeometry = new THREE.BufferGeometry();
    dustGeometry.setAttribute('position', new THREE.BufferAttribute(dustPositions, 3));
    const dust = new THREE.Points(
        dustGeometry,
        new THREE.PointsMaterial({ color: 0xb7e6ff, size: 0.018, transparent: true, opacity: 0.55 }),
    );
    composition.add(dust);

    const reducedMotionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
    const pointer = { x: 0, y: 0, targetX: 0, targetY: 0 };
    let frameId = 0;
    let inView = true;
    let disposed = false;
    let lastFrameTime = 0;
    let activeLook = 0;

    const renderFrame = (time = 0) => {
        frameId = 0;
        if (disposed || !inView || document.hidden) {
            return;
        }

        const frameInterval = window.innerWidth <= 620 ? 1000 / 30 : window.innerWidth <= 1024 ? 1000 / 45 : 0;
        if (frameInterval && time - lastFrameTime < frameInterval) {
            frameId = window.requestAnimationFrame(renderFrame);

            return;
        }

        lastFrameTime = time;
        const elapsed = time * 0.00022;
        const lookPosition = (time / 14000) % sceneLooks.length;
        const lookIndex = Math.floor(lookPosition);
        const nextLookIndex = (lookIndex + 1) % sceneLooks.length;
        const lookProgress = lookPosition - lookIndex;
        const blend = lookProgress * lookProgress * (3 - 2 * lookProgress);
        const currentLook = sceneLooks[lookIndex];
        const nextLook = sceneLooks[nextLookIndex];

        keyLight.color.lerpColors(currentLook.key, nextLook.key, blend);
        rimLight.color.lerpColors(currentLook.rim, nextLook.rim, blend);
        violetLight.color.lerpColors(currentLook.violet, nextLook.violet, blend);
        edgeLight.color.lerpColors(currentLook.edge, nextLook.edge, blend);

        if (lookProgress > 0.55 && activeLook !== nextLookIndex) {
            laptop.userData.screen.material.map = createWebsiteTexture(templates[nextLookIndex]);
            laptop.userData.screen.material.needsUpdate = true;
            activeLook = nextLookIndex;
        }

        pointer.x += (pointer.targetX - pointer.x) * 0.025;
        pointer.y += (pointer.targetY - pointer.y) * 0.025;

        composition.rotation.y = Math.sin(elapsed) * 0.035 + pointer.x * 0.045;
        composition.rotation.x = pointer.y * 0.022;
        person.position.y = Math.sin(elapsed * 1.6) * 0.025;
        halo.rotation.z += 0.00012;
        haloTwo.rotation.z -= 0.00009;
        dust.rotation.y += 0.00008;

        previews.forEach((preview, index) => {
            const phase = elapsed * 1.7 + index * 1.1;
            preview.position.y = preview.userData.baseY + Math.sin(phase) * 0.11;
            preview.position.x = preview.userData.baseX + Math.sin(phase * 0.45) * 0.055;
            preview.rotation.z += Math.sin(phase) * 0.00018;
        });

        renderer.render(scene, camera);
        frameId = window.requestAnimationFrame(renderFrame);
    };

    const renderOnce = () => {
        if (!disposed) {
            renderer.render(scene, camera);
        }
    };

    const updateAnimation = () => {
        if (reducedMotionQuery.matches || !inView || document.hidden) {
            window.cancelAnimationFrame(frameId);
            frameId = 0;
            renderOnce();

            return;
        }

        if (!frameId) {
            frameId = window.requestAnimationFrame(renderFrame);
        }
    };

    const resize = () => {
        const { width, height } = root.getBoundingClientRect();
        if (!width || !height) {
            return;
        }

        if (window.innerWidth <= 620) {
            composition.scale.setScalar(0.62);
            composition.position.set(0, 0.04, 0);
        } else if (window.innerWidth <= 1024) {
            composition.scale.setScalar(0.82);
            composition.position.set(1.05, 0.02, 0);
        } else {
            composition.scale.setScalar(0.92);
            composition.position.set(2.05, 0, 0);
        }

        const maxPixelRatio = window.innerWidth <= 620 ? 1 : window.innerWidth <= 1024 ? 1.15 : 1.5;
        renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, maxPixelRatio));
        renderer.setSize(width, height, false);
        camera.aspect = width / height;
        camera.updateProjectionMatrix();
        updateAnimation();
    };

    const onPointerMove = (event) => {
        const bounds = root.getBoundingClientRect();
        pointer.targetX = ((event.clientX - bounds.left) / bounds.width - 0.5) * 2;
        pointer.targetY = ((event.clientY - bounds.top) / bounds.height - 0.5) * 2;
    };

    const onPointerLeave = () => {
        pointer.targetX = 0;
        pointer.targetY = 0;
    };

    const onMotionPreferenceChange = () => updateAnimation();
    const onVisibilityChange = () => updateAnimation();
    const resizeObserver = new ResizeObserver(resize);
    const intersectionObserver = new IntersectionObserver(([entry]) => {
        inView = entry.isIntersecting;
        updateAnimation();
    }, { threshold: 0.05 });

    resizeObserver.observe(root);
    intersectionObserver.observe(root);
    root.addEventListener('pointermove', onPointerMove);
    root.addEventListener('pointerleave', onPointerLeave);
    reducedMotionQuery.addEventListener('change', onMotionPreferenceChange);
    document.addEventListener('visibilitychange', onVisibilityChange);
    resize();

    return () => {
        disposed = true;
        window.cancelAnimationFrame(frameId);
        resizeObserver.disconnect();
        intersectionObserver.disconnect();
        root.removeEventListener('pointermove', onPointerMove);
        root.removeEventListener('pointerleave', onPointerLeave);
        reducedMotionQuery.removeEventListener('change', onMotionPreferenceChange);
        document.removeEventListener('visibilitychange', onVisibilityChange);
        scene.traverse((object) => {
            object.geometry?.dispose();
            if (Array.isArray(object.material)) {
                object.material.forEach((material) => {
                    material.map?.dispose();
                    material.dispose();
                });
            } else {
                object.material?.map?.dispose();
                object.material?.dispose();
            }
        });
        renderer.dispose();
    };
}
