/**
 * Προεπισκόπηση χαρακτήρα (vector avatar, πλήρες σώμα).
 * @see https://www.dicebear.com/styles/open-peeps/
 */
import { createAvatar } from '@dicebear/core';
import * as openPeeps from '@dicebear/open-peeps';

/** Ένα head component ανά δείκτη χτένισματος (Open Peeps). */
const HEAD_BY_STYLE = [
    'short3',
    'medium2',
    'long',
    'longCurly',
    'bun',
    'dreads1',
    'mohawk2',
    'afro',
];

function hex6(h) {
    return String(h ?? '')
        .replace(/^#/, '')
        .slice(0, 6)
        .padEnd(6, '0');
}

function parsePresets(el) {
    try {
        return JSON.parse(el.dataset.presets || '{}');
    } catch {
        return {};
    }
}

function parseConfig(el) {
    try {
        return JSON.parse(el.dataset.config || '{}');
    } catch {
        return {};
    }
}

function readForm() {
    const form = document.getElementById('character-form');
    if (!form) return null;
    const fd = new FormData(form);
    return {
        gender: String(fd.get('gender') ?? 'female'),
        skin: String(fd.get('skin') ?? 'peach'),
        hair_color: String(fd.get('hair_color') ?? 'brown'),
        shirt: String(fd.get('shirt') ?? 'ember'),
        hair_style: Math.min(
            HEAD_BY_STYLE.length - 1,
            Math.max(0, parseInt(String(fd.get('hair_style') ?? '0'), 10) || 0)
        ),
    };
}

function buildSvgString({ userId, presets, state, size }) {
    const skin = hex6(presets.skin?.[state.skin] ?? 'f5c4a8');
    const hair = hex6(presets.hair_color?.[state.hair_color] ?? '5c3d2e');
    const shirt = hex6(presets.shirt?.[state.shirt] ?? 'e6392e');
    const head = HEAD_BY_STYLE[state.hair_style] ?? 'medium2';
    const seed = `up-${userId}|${state.gender}|${state.skin}|${state.hair_color}|${state.shirt}|${state.hair_style}`;

    return createAvatar(openPeeps, {
        seed,
        size,
        skinColor: [skin],
        headContrastColor: [hair],
        clothingColor: [shirt],
        head: [head],
        face: ['smile'],
        facialHairProbability: state.gender === 'male' ? 32 : 0,
        maskProbability: 0,
        accessoriesProbability: 0,
    }).toString();
}

function injectSvg(container, svgString, className, titleText = 'Χαρακτήρας προφίλ') {
    container.innerHTML = svgString;
    const svg = container.querySelector('svg');
    if (svg) {
        svg.setAttribute('class', className);
        svg.removeAttribute('width');
        svg.removeAttribute('height');
        svg.setAttribute('preserveAspectRatio', 'xMidYMid meet');
        svg.setAttribute('role', 'img');
        const title = document.createElementNS('http://www.w3.org/2000/svg', 'title');
        title.textContent = titleText;
        svg.insertBefore(title, svg.firstChild);
    }
}

const FOE_HEADS = [
    'dreads2',
    'bear',
    'mohawk2',
    'twists',
    'cornrows',
    'hatHip',
    'bun2',
    'pomp',
    'flatTopLong',
];
const FOE_FACES = ['rage', 'monster', 'veryAngry', 'contempt', 'suspicious', 'fear', 'cyclops'];

/**
 * Εχθρός — Open Peeps με σκοτεινή παλέτα, σταθερό seed ανά id/επίπεδο.
 */
function buildEnemySvgString(enemyId, enemyLevel) {
    const seed = `up-dungeon-foe|${enemyId}|L${enemyLevel}`;
    const skins = ['694d3d', '5c4033', '4e342e', '3e2723'];
    const clothes = ['b71c1c', '263238', '4a148c', 'bf360c', '1b5e20'];
    const hairs = ['1a1510', '3e2723', '212121'];
    const skin = skins[Math.abs(enemyId) % skins.length];
    const cloth = clothes[Math.abs(enemyLevel) % clothes.length];
    const hair = hairs[Math.abs(enemyId + enemyLevel) % hairs.length];
    const head = FOE_HEADS[Math.abs(enemyId) % FOE_HEADS.length];
    const face = FOE_FACES[Math.abs(enemyId + enemyLevel * 7) % FOE_FACES.length];

    return createAvatar(openPeeps, {
        seed,
        size: 320,
        skinColor: [skin],
        clothingColor: [cloth],
        headContrastColor: [hair],
        head: [head],
        face: [face],
        facialHairProbability: 45,
        maskProbability: 0,
        accessoriesProbability: 12,
    }).toString();
}

function paintPlayerFromMount(mount, size, extraClass) {
    const userId = mount.dataset.userId ?? '0';
    const presets = parsePresets(mount);
    const raw = parseConfig(mount);
    const state = {
        gender: raw.gender === 'male' ? 'male' : 'female',
        skin: raw.skin ?? 'peach',
        hair_color: raw.hair_color ?? 'brown',
        shirt: raw.shirt ?? 'ember',
        hair_style: Math.min(
            HEAD_BY_STYLE.length - 1,
            Math.max(0, parseInt(String(raw.hair_style ?? 0), 10) || 0)
        ),
    };
    const svg = buildSvgString({ userId, presets, state, size });
    injectSvg(
        mount,
        svg,
        `character-openpeeps-svg ${extraClass}`.trim(),
        'Ο χαρακτήρας σου'
    );
}

function hideSkeleton() {
    document.getElementById('character-preview-skeleton')?.setAttribute('hidden', '');
}

function wireEditor() {
    const mount = document.getElementById('character-live-preview');
    const form = document.getElementById('character-form');
    if (!mount || !form) return;

    const userId = mount.dataset.userId ?? '0';
    const presets = parsePresets(mount);

    function refresh() {
        const state = readForm();
        if (!state) return;
        try {
            const svg = buildSvgString({ userId, presets, state, size: 480 });
            injectSvg(mount, svg, 'character-openpeeps-svg');
            hideSkeleton();
        } catch (e) {
            console.error(e);
            mount.innerHTML =
                '<p class="character-render-error" role="alert">Δεν ήταν δυνατή η εμφάνιση του χαρακτήρα.</p>';
            hideSkeleton();
        }
    }

    refresh();
    form.addEventListener('change', refresh);
    form.addEventListener('input', refresh);

    const btn = document.getElementById('character-randomize');
    if (btn) {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const f = document.getElementById('character-form');
            if (!f) return;
            function pickRandom(name) {
                const nodes = f.querySelectorAll(`input[name="${name}"]`);
                const arr = Array.from(nodes);
                if (!arr.length) return;
                const i = Math.floor(Math.random() * arr.length);
                arr.forEach((el, j) => {
                    el.checked = j === i;
                });
                arr[i].dispatchEvent(new Event('input', { bubbles: true }));
                arr[i].dispatchEvent(new Event('change', { bubbles: true }));
            }
            pickRandom('gender');
            pickRandom('skin');
            pickRandom('hair_color');
            pickRandom('shirt');
            pickRandom('hair_style');
            document.querySelector('.character-save-btn')?.focus();
        });
    }
}

function wireDashboard() {
    const mount = document.getElementById('dashboard-character-avatar');
    if (!mount) return;

    try {
        paintPlayerFromMount(mount, 200, 'character-openpeeps-svg--compact');
    } catch {
        mount.innerHTML = '';
    }

    document.getElementById('dashboard-avatar-skeleton')?.setAttribute('hidden', '');
}

function wireDungeonBattle() {
    const player = document.getElementById('dungeon-player-avatar');
    const enemy = document.getElementById('dungeon-enemy-avatar');
    if (!player || !enemy) return;

    try {
        paintPlayerFromMount(player, 260, 'dungeon-battle-avatar dungeon-battle-avatar--player');
    } catch (e) {
        console.error(e);
        player.innerHTML = '<p class="dungeon-avatar-fallback">—</p>';
    }

    const enemyId = parseInt(enemy.dataset.enemyId ?? '0', 10);
    const enemyLevel = parseInt(enemy.dataset.enemyLevel ?? '1', 10);
    try {
        const svg = buildEnemySvgString(enemyId, enemyLevel);
        injectSvg(
            enemy,
            svg,
            'character-openpeeps-svg dungeon-battle-avatar dungeon-battle-avatar--foe',
            'Εχθρός'
        );
    } catch (e) {
        console.error(e);
        enemy.innerHTML = '<p class="dungeon-avatar-fallback">?</p>';
    }

    document.getElementById('dungeon-player-skeleton')?.setAttribute('hidden', '');
    document.getElementById('dungeon-enemy-skeleton')?.setAttribute('hidden', '');
}

wireEditor();
wireDashboard();
wireDungeonBattle();
