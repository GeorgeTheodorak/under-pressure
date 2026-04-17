/**
 * Μάχη dungeon χωρίς full-page reload σε κάθε γύρο (fetch + JSON).
 */
function initDungeonBattle(root) {
    if (!root || root.dataset.dungeonBattleInit === '1') {
        return;
    }
    root.dataset.dungeonBattleInit = '1';

    const startUrl = root.dataset.startUrl;
    const turnUrl = root.dataset.turnUrl;
    const token = root.dataset.csrfToken;
    const idleEl = document.getElementById('dungeon-battle-idle');
    const activeEl = document.getElementById('dungeon-battle-active');
    const logWrap = document.getElementById('dungeon-battle-log-wrap');
    const logEl = document.getElementById('dungeon-battle-log');
    const alertEl = document.getElementById('dungeon-battle-inline-alert');
    const startForm = root.querySelector('form.dungeon-fight-form');

    function queryActive(sel) {
        return activeEl ? activeEl.querySelector(sel) : root.querySelector(sel);
    }

    let playerFill = queryActive('.dungeon-hp-fill--player');
    let foeFill = queryActive('.dungeon-hp-fill--foe');
    let playerNum = queryActive('.dungeon-hp-num--player');
    let foeNum = queryActive('.dungeon-hp-num--foe');
    const pointsEl = document.getElementById('dungeon-points-value');
    const streakEl = document.getElementById('dungeon-streak-value');
    const runsEl = document.getElementById('dungeon-runs-value');

    function jsonPost(url, body) {
        return fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': token,
            },
            body: JSON.stringify({ _token: token, ...body }),
        }).then(async (res) => {
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                const msg =
                    data.message ||
                    (data.errors && data.errors.move && data.errors.move[0]) ||
                    'Αποτυχία αιτήματος.';
                throw new Error(msg);
            }
            return data;
        });
    }

    function refreshHpRefs() {
        playerFill = queryActive('.dungeon-hp-fill--player');
        foeFill = queryActive('.dungeon-hp-fill--foe');
        playerNum = queryActive('.dungeon-hp-num--player');
        foeNum = queryActive('.dungeon-hp-num--foe');
    }

    function setHp(battle) {
        refreshHpRefs();
        if (!battle || !playerFill || !foeFill || !playerNum || !foeNum) {
            return;
        }
        const pm = Math.max(1, Number(battle.player_max) || 1);
        const em = Math.max(1, Number(battle.enemy_max) || 1);
        const ph = Number(battle.player_hp) || 0;
        const eh = Number(battle.enemy_hp) || 0;
        playerFill.style.width = `${Math.min(100, (ph / pm) * 100).toFixed(1)}%`;
        foeFill.style.width = `${Math.min(100, (eh / em) * 100).toFixed(1)}%`;
        playerNum.textContent = `${ph} / ${pm}`;
        foeNum.textContent = `${eh} / ${em}`;
    }

    function appendRound(lastRound) {
        if (!logEl || !lastRound || !lastRound.player) {
            return;
        }
        const roundDiv = document.createElement('div');
        roundDiv.className = 'dungeon-battle-log-round';
        const pYou = document.createElement('p');
        pYou.className = 'dungeon-battle-log-line dungeon-battle-log-line--you';
        pYou.textContent = `Εσύ · ${lastRound.player.line}`;
        roundDiv.appendChild(pYou);
        if (lastRound.enemy) {
            const pFoe = document.createElement('p');
            pFoe.className = 'dungeon-battle-log-line dungeon-battle-log-line--foe';
            pFoe.textContent = lastRound.enemy.line;
            roundDiv.appendChild(pFoe);
        }
        logEl.appendChild(roundDiv);
        logEl.scrollTop = logEl.scrollHeight;
    }

    function showAlert(kind, html) {
        if (!alertEl) {
            return;
        }
        alertEl.hidden = false;
        alertEl.classList.remove('is-hidden', 'dungeon-battle-inline-alert--ok', 'dungeon-battle-inline-alert--loss');
        if (kind === 'ok') {
            alertEl.classList.add('dungeon-battle-inline-alert--ok');
        } else {
            alertEl.classList.add('dungeon-battle-inline-alert--loss');
        }
        alertEl.innerHTML = html;
    }

    function disableMoves(disabled) {
        root.querySelectorAll('form.dungeon-move-form').forEach((form) => {
            const btn = form.querySelector('button[type="submit"]');
            if (btn) {
                btn.disabled = disabled;
            }
        });
    }

    function syncSidebar(data) {
        if (data.dungeon_points != null && pointsEl) {
            pointsEl.textContent = String(data.dungeon_points);
        }
        if (data.dungeon_state) {
            const st = data.dungeon_state;
            if (streakEl && st.best_streak != null) {
                streakEl.textContent = String(st.best_streak);
            }
            if (runsEl && st.runs_cleared != null) {
                runsEl.textContent = String(st.runs_cleared);
            }
        }
    }

    function scheduleReloadAfterBattle() {
        window.setTimeout(() => {
            window.location.reload();
        }, 2200);
    }

    function onMoveSubmit(e) {
        e.preventDefault();
        const form = e.target;
        const moveInput = form.querySelector('input[name="move"]');
        const move = moveInput ? moveInput.value : 'punch';
        disableMoves(true);
        jsonPost(turnUrl, { move })
            .then((data) => {
                syncSidebar(data);
                if (data.battle) {
                    setHp(data.battle);
                }
                if (data.last_round) {
                    appendRound(data.last_round);
                }
                if (data.finished) {
                    disableMoves(true);
                    if (data.won && data.dungeon_result) {
                        const dr = data.dungeon_result;
                        let extra = '';
                        if (dr.points_earned) {
                            extra += ` <span class="dungeon-flash-meta">(+${dr.points_earned} dungeon`;
                            if (dr.bonus_xp) {
                                extra += `, +${dr.bonus_xp} XP`;
                            }
                            extra += ')</span>';
                        }
                        showAlert('ok', `${dr.message || 'Νίκη!'}${extra}`);
                    } else {
                        showAlert(
                            'loss',
                            data.dungeon_result && data.dungeon_result.message
                                ? data.dungeon_result.message
                                : 'Ήττα! Η σειρά ξαναρχίζει από την αρχή.'
                        );
                    }
                    scheduleReloadAfterBattle();
                    return;
                }
                disableMoves(false);
            })
            .catch((err) => {
                showAlert('loss', err.message || 'Σφάλμα.');
                disableMoves(false);
            });
    }

    function bindMoveForms() {
        root.querySelectorAll('form.dungeon-move-form').forEach((form) => {
            form.addEventListener('submit', onMoveSubmit);
        });
    }

    if (startForm && startUrl && idleEl && activeEl) {
        startForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const btn = startForm.querySelector('button[type="submit"]');
            if (btn) {
                btn.disabled = true;
            }
            jsonPost(startUrl, {})
                .then((data) => {
                    idleEl.hidden = true;
                    activeEl.hidden = false;
                    if (logEl) {
                        logEl.innerHTML = '';
                    }
                    if (logWrap) {
                        logWrap.hidden = false;
                    }
                    if (data.battle) {
                        setHp(data.battle);
                    }
                    root.querySelectorAll('form.dungeon-move-form button[type="submit"]').forEach((b) => {
                        b.disabled = false;
                    });
                })
                .catch((err) => {
                    showAlert('loss', err.message || 'Σφάλμα.');
                    if (btn) {
                        btn.disabled = false;
                    }
                });
        });
    }

    bindMoveForms();
}

document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('dungeon-battle-root');
    initDungeonBattle(root);
});
