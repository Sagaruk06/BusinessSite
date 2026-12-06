import * as THREE from 'three';

function createPanelTexture(title, variant) {
    const canvas = document.createElement('canvas');
    canvas.width = 512;
    canvas.height = 300;

    const context = canvas.getContext('2d');
    const gradient = context.createLinearGradient(0, 0, 512, 300);
    gradient.addColorStop(0, '#17294e');
    gradient.addColorStop(1, '#10172d');

    context.fillStyle = gradient;
    context.fillRect(0, 0, 512, 300);
    context.fillStyle = '#1f2d4d';
    context.fillRect(0, 0, 512, 35);

    ['#ff7b83', '#f4c66b', '#64d8be'].forEach((color, index) => {
        context.beginPath();
        context.fillStyle = color;
        context.arc(17 + index * 17, 17, 4, 0, Math.PI * 2);
        context.fill();
    });

    context.fillStyle = '#9baccb';
    context.font = '600 13px Arial, sans-serif';
    context.fillText(title, 82, 22);

    context.fillStyle = '#e9f4ff';
    context.font = '700 23px Arial, sans-serif';
    context.fillText(variant === 0 ? 'Make it yours.' : 'Your next step.', 27, 86);
    context.fillStyle = '#8fa3c5';
    context.font = '13px Arial, sans-serif';
    context.fillText('A considered space for your business.', 27, 111);

    if (variant === 1) {
        const bars = [56, 88, 70, 116, 94, 139, 111];
        bars.forEach((height, index) => {
            const x = 33 + index * 27;
            const y = 257 - height;
            const bar = context.createLinearGradient(x, y, x, 257);
            bar.addColorStop(0, '#74e1f4');
            bar.addColorStop(1, '#5d80db');
            context.fillStyle = bar;
            context.fillRect(x, y, 14, height);
        });
        context.strokeStyle = 'rgba(144, 170, 212, .25)';
        context.beginPath();
        context.moveTo(25, 257);
        context.lineTo(235, 257);
        context.stroke();
    } else {
        const hero = context.createLinearGradient(300, 127, 480, 265);
        hero.addColorStop(0, 'rgba(58, 168, 218, .92)');
        hero.addColorStop(1, 'rgba(92, 83, 186, .8)');
        context.fillStyle = hero;
        context.beginPath();
        context.roundRect(292, 70, 193, 184, 12);
        context.fill();
        context.fillStyle = 'rgba(255,255,255,.82)';
        context.beginPath();
        context.arc(388, 144, 35, 0, Math.PI * 2);
        context.fill();
        context.fillStyle = 'rgba(217,243,255,.7)';
        context.beginPath();
        context.ellipse(388, 239, 76, 49, 0, Math.PI, 0, true);
        context.fill();
        context.fillStyle = '#6f8db6';
        context.fillRect(28, 143, 126, 6);
        context.fillRect(28, 161, 98, 6);
        context.fillStyle = '#61c9eb';
        context.beginPath();
        context.roundRect(28, 190, 96, 27, 6);
        context.fill();
    }

    context.fillStyle = 'rgba(154, 180, 218, .3)';
    context.beginPath();
    context.roundRect(27, 270, 458, 1, .5);
    context.fill();

    const texture = new THREE.CanvasTexture(canvas);
    texture.colorSpace = THREE.SRGBColorSpace;
    texture.anisotropy = 4;

    return texture;
}

function createInterfacePanel(title, variant, position, rotation) {
    const group = new THREE.Group();
    group.position.set(...position);
    group.rotation.set(...rotation);

    const frameMaterial = new THREE.MeshPhysicalMaterial({
        color: 0x182b4c,
        metalness: 0.72,
        roughness: 0.25,
        transparent: true,
        opacity: 0.96,
        clearcoat: 0.9,
    });
    const frame = new THREE.Mesh(new THREE.BoxGeometry(1.43, 0.88, 0.055), frameMaterial);
    group.add(frame);

    const texture = createPanelTexture(title, variant);
    const screenMaterial = new THREE.MeshBasicMaterial({
        map: texture,
        transparent: true,
        side: THREE.DoubleSide,
    });
    const screen = new THREE.Mesh(new THREE.PlaneGeometry(1.37, 0.81), screenMaterial);
    screen.position.z = 0.031;
    group.add(screen);

    const edge = new THREE.LineSegments(
        new THREE.EdgesGeometry(new THREE.BoxGeometry(1.45, 0.9, 0.06)),
        new THREE.LineBasicMaterial({ color: variant === 1 ? 0x8c88ff : 0x6fdcff, transparent: true, opacity: 0.72 }),
    );
    group.add(edge);

    return group;
}

export function mountAuthScene(root) {
    const canvas = root.querySelector('canvas');

    if (!canvas) {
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
        console.warn('BusinessSite 3D preview could not initialize; showing the visual fallback.', error);
        root.dataset.sceneFallback = 'true';

        return () => {};
    }

    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(36, 1, 0.1, 40);
    camera.position.set(0, 0, 7.5);

    const composition = new THREE.Group();
    composition.scale.setScalar(0.83);
    scene.add(composition);

    scene.add(new THREE.AmbientLight(0xb9d7ff, 1.65));

    const keyLight = new THREE.PointLight(0x54c5ff, 92, 12, 2);
    keyLight.position.set(-2.2, 2.8, 3.2);
    scene.add(keyLight);

    const violetLight = new THREE.PointLight(0x8b67ff, 65, 10, 2);
    violetLight.position.set(2.4, -1.6, 1.5);
    scene.add(violetLight);

    const core = new THREE.Group();
    composition.add(core);

    const globe = new THREE.Mesh(
        new THREE.SphereGeometry(1.02, 56, 56),
        new THREE.MeshPhysicalMaterial({
            color: 0x15518b,
            emissive: 0x0b4080,
            emissiveIntensity: 0.52,
            metalness: 0.82,
            roughness: 0.28,
            clearcoat: 1,
            clearcoatRoughness: 0.2,
        }),
    );
    core.add(globe);

    const wireGlobe = new THREE.Mesh(
        new THREE.IcosahedronGeometry(1.055, 2),
        new THREE.MeshBasicMaterial({
            color: 0x67d9ff,
            wireframe: true,
            transparent: true,
            opacity: 0.17,
        }),
    );
    core.add(wireGlobe);

    const rings = [
        { radius: 1.52, tube: 0.012, color: 0x51d5ff, rotation: [0.85, 0.2, 0.28] },
        { radius: 1.81, tube: 0.009, color: 0x8a79ff, rotation: [1.32, -0.5, -0.38] },
        { radius: 1.28, tube: 0.008, color: 0x87ecdc, rotation: [0.22, 0.8, 0.98] },
    ];

    rings.forEach(({ radius, tube, color, rotation }) => {
        const ring = new THREE.Mesh(
            new THREE.TorusGeometry(radius, tube, 8, 144),
            new THREE.MeshBasicMaterial({ color, transparent: true, opacity: 0.65 }),
        );
        ring.rotation.set(...rotation);
        composition.add(ring);
    });

    const panels = [
        createInterfacePanel('Website builder', 0, [-1.76, 0.67, -0.34], [0.08, -0.24, -0.08]),
        createInterfacePanel('Business insights', 1, [1.76, 0.58, -0.58], [0.02, 0.23, 0.08]),
        createInterfacePanel('A clear first impression', 0, [-1.48, -0.92, 0.08], [-0.08, -0.2, 0.04]),
        createInterfacePanel('Growth dashboard', 1, [1.55, -0.98, -0.42], [-0.08, 0.2, -0.04]),
    ];
    panels.forEach((panel) => {
        panel.userData.baseY = panel.position.y;
        composition.add(panel);
    });

    const particlePositions = new Float32Array(126 * 3);

    for (let index = 0; index < particlePositions.length; index += 3) {
        const radius = 2.2 + Math.random() * 1.6;
        const theta = Math.random() * Math.PI * 2;
        const phi = Math.acos((Math.random() * 2) - 1);
        particlePositions[index] = radius * Math.sin(phi) * Math.cos(theta);
        particlePositions[index + 1] = radius * Math.sin(phi) * Math.sin(theta);
        particlePositions[index + 2] = radius * Math.cos(phi) * 0.55;
    }

    const particleGeometry = new THREE.BufferGeometry();
    particleGeometry.setAttribute('position', new THREE.BufferAttribute(particlePositions, 3));
    const particles = new THREE.Points(
        particleGeometry,
        new THREE.PointsMaterial({ color: 0x9feaff, size: 0.025, transparent: true, opacity: 0.72 }),
    );
    composition.add(particles);

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const pointer = { x: 0, y: 0 };
    const targetPointer = { x: 0, y: 0 };
    let frameId = 0;
    let disposed = false;

    const renderFrame = (time = 0) => {
        if (disposed) {
            return;
        }

        frameId = window.requestAnimationFrame(renderFrame);

        const elapsed = time * 0.00018;
        pointer.x += (targetPointer.x - pointer.x) * 0.035;
        pointer.y += (targetPointer.y - pointer.y) * 0.035;

        composition.rotation.y = Math.sin(elapsed) * 0.12 + pointer.x * 0.12;
        composition.rotation.x = pointer.y * 0.065;
        core.rotation.y += 0.0008;
        wireGlobe.rotation.y -= 0.00055;
        particles.rotation.y += 0.00018;

        panels.forEach((panel, index) => {
            panel.position.y = panel.userData.baseY + Math.sin(elapsed * 2 + index * 1.7) * 0.035;
        });

        renderer.render(scene, camera);
    };

    const resize = () => {
        const { width, height } = root.getBoundingClientRect();

        if (!width || !height) {
            return;
        }

        renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.6));
        renderer.setSize(width, height, false);
        camera.aspect = width / height;
        camera.updateProjectionMatrix();

        if (reducedMotion) {
            renderer.render(scene, camera);
        }
    };

    const onPointerMove = (event) => {
        const bounds = root.getBoundingClientRect();
        targetPointer.x = ((event.clientX - bounds.left) / bounds.width - 0.5) * 2;
        targetPointer.y = ((event.clientY - bounds.top) / bounds.height - 0.5) * 2;
    };

    const onPointerLeave = () => {
        targetPointer.x = 0;
        targetPointer.y = 0;
    };

    const resizeObserver = new ResizeObserver(resize);
    resizeObserver.observe(root);
    root.addEventListener('pointermove', onPointerMove);
    root.addEventListener('pointerleave', onPointerLeave);
    resize();

    if (reducedMotion) {
        renderer.render(scene, camera);
    } else {
        frameId = window.requestAnimationFrame(renderFrame);
    }

    return () => {
        disposed = true;
        window.cancelAnimationFrame(frameId);
        resizeObserver.disconnect();
        root.removeEventListener('pointermove', onPointerMove);
        root.removeEventListener('pointerleave', onPointerLeave);
        scene.traverse((object) => {
            object.geometry?.dispose();

            if (Array.isArray(object.material)) {
                object.material.forEach((material) => material.dispose());
            } else {
                object.material?.dispose();
            }
        });
        renderer.dispose();
    };
}
