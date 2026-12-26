import * as THREE from 'three';

const MOODS = {
    cobalt: { bg: 0x060b16, fog: 0x060b16, a: 0x38bdf8, b: 0x818cf8, c: 0xc084fc },
    aurora: { bg: 0x041214, fog: 0x041214, a: 0x2dd4bf, b: 0x38bdf8, c: 0xa7f3d0 },
    solar:  { bg: 0x130b09, fog: 0x130b09, a: 0xfb923c, b: 0xf43f5e, c: 0xfde047 },
    studio: { bg: 0x0c0e14, fog: 0x0c0e14, a: 0xe2e8f0, b: 0x94a3b8, c: 0x60a5fa },
};

function createCoreGeometry(shape) {
    switch (shape) {
        case 'lattice':
            return new THREE.IcosahedronGeometry(2.15, 2);
        case 'rings':
            return new THREE.TorusGeometry(1.9, 0.56, 36, 120);
        case 'prism':
            return new THREE.OctahedronGeometry(2.2, 1);
        case 'sculpt':
        default:
            return new THREE.TorusKnotGeometry(1.48, 0.44, 190, 32, 2, 3);
    }
}

export function initScene3D(canvas) {
    if (!canvas) return null;

    const prefersReduced = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
    const mode = canvas.dataset.sceneMode || 'hero';
    const isCalm = mode === 'editor' || mode === 'dashboard';
    const baseZ = mode === 'editor' ? 12.2 : mode === 'dashboard' ? 10.6 : 8.8;
    const speedFactor = mode === 'editor' ? 0.38 : mode === 'dashboard' ? 0.55 : 1.0;

    let renderer;
    try {
        renderer = new THREE.WebGLRenderer({ canvas, antialias: true, alpha: true, powerPreference: 'high-performance' });
    } catch {
        canvas.dataset.fallback = 'true';
        return null;
    }

    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    renderer.setSize(window.innerWidth, window.innerHeight);
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = isCalm ? 0.92 : 1.15;

    const scene = new THREE.Scene();
    scene.fog = new THREE.FogExp2(MOODS.cobalt.fog, isCalm ? 0.058 : 0.042);

    const camera = new THREE.PerspectiveCamera(46, window.innerWidth / window.innerHeight, 0.1, 120);
    camera.position.set(0, 0.35, baseZ);

    // Lighting rig
    const ambient = new THREE.AmbientLight(0xdbeafe, 0.48);
    scene.add(ambient);

    const keyLight = new THREE.PointLight(MOODS.cobalt.a, 48, 40, 1.4);
    keyLight.position.set(5.5, 4.2, 6);
    scene.add(keyLight);

    const fillLight = new THREE.PointLight(MOODS.cobalt.b, 42, 40, 1.4);
    fillLight.position.set(-5.8, -2.5, 4.5);
    scene.add(fillLight);

    const rimLight = new THREE.PointLight(MOODS.cobalt.c, 36, 40, 1.5);
    rimLight.position.set(0.5, 5.5, -5.5);
    scene.add(rimLight);

    // Hero 3D sculptural group
    const worldGroup = new THREE.Group();
    scene.add(worldGroup);

    const coreMaterial = new THREE.MeshPhysicalMaterial({
        color: 0xffffff,
        metalness: 0.25,
        roughness: 0.12,
        transmission: 0.62,
        thickness: 1.4,
        ior: 1.45,
        iridescence: 0.9,
        iridescenceIOR: 1.32,
        clearcoat: 1.0,
        clearcoatRoughness: 0.08,
        emissive: new THREE.Color(MOODS.cobalt.b),
        emissiveIntensity: 0.22,
    });

    const wireMaterial = new THREE.MeshBasicMaterial({
        color: MOODS.cobalt.a,
        wireframe: true,
        transparent: true,
        opacity: 0.26,
    });

    let coreMesh = new THREE.Mesh(createCoreGeometry('sculpt'), coreMaterial);
    let wireMesh = new THREE.Mesh(createCoreGeometry('sculpt'), wireMaterial);
    wireMesh.scale.setScalar(1.06);
    worldGroup.add(coreMesh);
    worldGroup.add(wireMesh);

    // Orbital glowing rings
    const ringMatA = new THREE.MeshBasicMaterial({ color: MOODS.cobalt.a, transparent: true, opacity: 0.55 });
    const ringMatB = new THREE.MeshBasicMaterial({ color: MOODS.cobalt.b, transparent: true, opacity: 0.42 });
    const ringA = new THREE.Mesh(new THREE.TorusGeometry(3.25, 0.018, 12, 160), ringMatA);
    ringA.rotation.set(Math.PI * 0.36, 0.3, 0);
    const ringB = new THREE.Mesh(new THREE.TorusGeometry(3.95, 0.014, 12, 160), ringMatB);
    ringB.rotation.set(-Math.PI * 0.28, -0.45, 0.2);
    worldGroup.add(ringA, ringB);

    // Floating 3D UI blueprint plates representing generated website layers
    const platesGroup = new THREE.Group();
    const plateMat = new THREE.MeshPhysicalMaterial({
        color: 0x0f172a,
        transparent: true,
        opacity: 0.44,
        roughness: 0.2,
        metalness: 0.4,
        side: THREE.DoubleSide,
    });
    const edgeMat = new THREE.LineBasicMaterial({ color: MOODS.cobalt.a, transparent: true, opacity: 0.72 });

    const plateConfigs = [
        { pos: [-4.1, 1.45, -1.6], rot: [0.1, 0.48, -0.06], size: [2.2, 1.35] },
        { pos: [4.2, -1.15, -1.2], rot: [-0.08, -0.52, 0.05], size: [2.4, 1.45] },
        { pos: [3.2, 2.1, -3.4], rot: [0.18, -0.35, -0.08], size: [1.9, 1.1] },
        { pos: [-3.3, -2.0, -3.1], rot: [-0.14, 0.42, 0.07], size: [1.85, 1.05] },
        { pos: [0.0, -2.85, -4.6], rot: [-0.28, 0.0, 0.0], size: [3.2, 1.6] },
    ];

    const plates = plateConfigs.map((cfg, i) => {
        const geo = new THREE.PlaneGeometry(cfg.size[0], cfg.size[1]);
        const mesh = new THREE.Mesh(geo, plateMat);
        const edges = new THREE.LineSegments(new THREE.EdgesGeometry(geo), edgeMat);
        mesh.add(edges);
        mesh.position.set(...cfg.pos);
        mesh.rotation.set(...cfg.rot);
        mesh.userData = { baseY: cfg.pos[1], phase: i * 1.35 };
        platesGroup.add(mesh);
        return mesh;
    });
    worldGroup.add(platesGroup);

    // 3D particle constellation field
    const count = 1350;
    const positions = new Float32Array(count * 3);
    const colors = new Float32Array(count * 3);
    const cA = new THREE.Color(MOODS.cobalt.a);
    const cB = new THREE.Color(MOODS.cobalt.b);
    for (let i = 0; i < count; i++) {
        const r = 6 + Math.random() * 24;
        const theta = Math.random() * Math.PI * 2;
        const phi = Math.acos(2 * Math.random() - 1);
        positions[i * 3] = r * Math.sin(phi) * Math.cos(theta);
        positions[i * 3 + 1] = r * Math.sin(phi) * Math.sin(theta) * 0.72;
        positions[i * 3 + 2] = r * Math.cos(phi) - 5;

        const mixed = cA.clone().lerp(cB, Math.random());
        colors[i * 3] = mixed.r;
        colors[i * 3 + 1] = mixed.g;
        colors[i * 3 + 2] = mixed.b;
    }
    const starGeo = new THREE.BufferGeometry();
    starGeo.setAttribute('position', new THREE.BufferAttribute(positions, 3));
    starGeo.setAttribute('color', new THREE.BufferAttribute(colors, 3));
    const starMat = new THREE.PointsMaterial({
        size: 0.065,
        vertexColors: true,
        transparent: true,
        opacity: 0.82,
        blending: THREE.AdditiveBlending,
        depthWrite: false,
    });
    const stars = new THREE.Points(starGeo, starMat);
    scene.add(stars);

    // Subtle spatial perspective grid floor
    const gridHelper = new THREE.GridHelper(48, 36, MOODS.cobalt.a, 0x1e293b);
    gridHelper.position.y = -4.8;
    gridHelper.material.transparent = true;
    gridHelper.material.opacity = 0.22;
    scene.add(gridHelper);

    // State driven by user controls & scroll
    const state = {
        shape: 'sculpt',
        mood: 'cobalt',
        speed: 1,
        depth: 1,
        pointerX: 0,
        pointerY: 0,
        targetPointerX: 0,
        targetPointerY: 0,
        scrollProgress: 0,
        targetScroll: 0,
    };

    const setShape = (shape) => {
        if (state.shape === shape) return;
        state.shape = shape;
        const nextGeo = createCoreGeometry(shape);
        coreMesh.geometry.dispose();
        wireMesh.geometry.dispose();
        coreMesh.geometry = nextGeo;
        wireMesh.geometry = nextGeo.clone();
    };

    const setMood = (moodKey) => {
        const mood = MOODS[moodKey] || MOODS.cobalt;
        state.mood = moodKey;
        document.documentElement.style.setProperty('--wb-accent-a', `#${mood.a.toString(16).padStart(6, '0')}`);
        document.documentElement.style.setProperty('--wb-accent-b', `#${mood.b.toString(16).padStart(6, '0')}`);
        document.documentElement.style.setProperty('--wb-void', `#${mood.bg.toString(16).padStart(6, '0')}`);
        scene.fog.color.setHex(mood.fog);
        keyLight.color.setHex(mood.a);
        fillLight.color.setHex(mood.b);
        rimLight.color.setHex(mood.c);
        coreMaterial.emissive.setHex(mood.b);
        wireMaterial.color.setHex(mood.a);
        ringMatA.color.setHex(mood.a);
        ringMatB.color.setHex(mood.b);
        edgeMat.color.setHex(mood.a);
    };

    const onPointerMove = (e) => {
        state.targetPointerX = (e.clientX / window.innerWidth) * 2 - 1;
        state.targetPointerY = -(e.clientY / window.innerHeight) * 2 + 1;
    };

    const onScroll = () => {
        const maxScroll = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
        state.targetScroll = Math.min(1, Math.max(0, window.scrollY / maxScroll));
    };

    const onResize = () => {
        camera.aspect = window.innerWidth / window.innerHeight;
        camera.updateProjectionMatrix();
        renderer.setSize(window.innerWidth, window.innerHeight);
    };

    window.addEventListener('pointermove', onPointerMove, { passive: true });
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onResize);
    onScroll();

    // Also accept external control events from Alpine UI
    window.addEventListener('tenmin:scene', (e) => {
        const detail = e.detail || {};
        if (detail.shape) setShape(detail.shape);
        if (detail.mood) setMood(detail.mood);
        if (typeof detail.speed === 'number') state.speed = detail.speed;
        if (typeof detail.depth === 'number') state.depth = detail.depth;
    });

    const clock = new THREE.Clock();
    let rafId = 0;

    const animate = () => {
        rafId = requestAnimationFrame(animate);
        const dt = Math.min(0.05, clock.getDelta());
        const t = clock.elapsedTime;
        const motionScale = prefersReduced ? 0.1 : state.speed;

        // Smooth damping
        state.pointerX += (state.targetPointerX - state.pointerX) * 0.05;
        state.pointerY += (state.targetPointerY - state.pointerY) * 0.05;
        state.scrollProgress += (state.targetScroll - state.scrollProgress) * 0.055;

        const sp = state.scrollProgress;

        // Scroll-choreographed 3D camera flight
        const camZ = baseZ - sp * (isCalm ? 1.0 : 2.6) + (state.depth - 1) * 1.4;
        const camX = state.pointerX * (isCalm ? 0.65 : 1.25) + Math.sin(sp * Math.PI * 1.4) * (isCalm ? 0.7 : 1.65);
        const camY = 0.3 + state.pointerY * (isCalm ? 0.45 : 0.85) - sp * (isCalm ? 0.6 : 1.4);
        camera.position.x += (camX - camera.position.x) * 0.06;
        camera.position.y += (camY - camera.position.y) * 0.06;
        camera.position.z += (camZ - camera.position.z) * 0.06;
        camera.lookAt(0, -sp * 0.55, 0);

        // Rotate central sculpture + rings
        coreMesh.rotation.y += dt * 0.34 * motionScale * speedFactor;
        coreMesh.rotation.x += dt * 0.18 * motionScale * speedFactor;
        wireMesh.rotation.copy(coreMesh.rotation);
        wireMesh.scale.setScalar(1.06 + Math.sin(t * 0.9) * 0.025 + sp * 0.32);

        ringA.rotation.z += dt * 0.18 * motionScale * speedFactor;
        ringB.rotation.z -= dt * 0.14 * motionScale * speedFactor;

        // Spread floating 3D blueprint plates outward as user scrolls
        const spread = 1 + sp * 0.55;
        platesGroup.rotation.y = state.pointerX * 0.16 + sp * 0.65;
        plates.forEach((plate, idx) => {
            const base = plateConfigs[idx];
            plate.position.x = base.pos[0] * spread;
            plate.position.y = base.pos[1] + Math.sin(t * 0.75 + plate.userData.phase) * 0.16 * motionScale * speedFactor;
            plate.position.z = base.pos[2] - sp * 0.9;
        });

        // Gentle drift of constellation & grid
        stars.rotation.y += dt * 0.022 * motionScale * speedFactor;
        stars.rotation.x = state.pointerY * 0.05;
        gridHelper.position.z = (t * 0.5 * motionScale * speedFactor) % 1.33;

        renderer.render(scene, camera);
    };
    animate();

    return {
        setShape,
        setMood,
        destroy() {
            cancelAnimationFrame(rafId);
            window.removeEventListener('pointermove', onPointerMove);
            window.removeEventListener('scroll', onScroll);
            window.removeEventListener('resize', onResize);
            renderer.dispose();
        },
    };
}

export function initTiltCards() {
    const cards = document.querySelectorAll('[data-tilt-card]');
    const prefersReduced = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
    if (prefersReduced) return;

    cards.forEach((card) => {
        const strength = Number(card.getAttribute('data-tilt-strength') || 11);
        const onMove = (e) => {
            const rect = card.getBoundingClientRect();
            const px = (e.clientX - rect.left) / rect.width;
            const py = (e.clientY - rect.top) / rect.height;
            const rx = (0.5 - py) * strength * 2;
            const ry = (px - 0.5) * strength * 2;
            card.style.setProperty('--rx', `${rx.toFixed(2)}deg`);
            card.style.setProperty('--ry', `${ry.toFixed(2)}deg`);
            card.style.setProperty('--gx', `${(px * 100).toFixed(1)}%`);
            card.style.setProperty('--gy', `${(py * 100).toFixed(1)}%`);
            card.classList.add('is-tilting');
        };
        const onLeave = () => {
            card.style.setProperty('--rx', '0deg');
            card.style.setProperty('--ry', '0deg');
            card.classList.remove('is-tilting');
        };
        card.addEventListener('pointermove', onMove);
        card.addEventListener('pointerleave', onLeave);
    });
}
