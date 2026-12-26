import Alpine from 'alpinejs';
import { initScene3D, initTiltCards } from './scene3d';

window.Alpine = Alpine;
Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    const canvas = document.getElementById('wb-scene-3d');
    if (canvas) {
        initScene3D(canvas);
    }
    initTiltCards();
});
