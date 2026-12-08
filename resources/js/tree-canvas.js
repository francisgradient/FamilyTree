// KinFlow canvas — Alpine component. Server data in via `payload`, user intent out via Livewire events.
const LAYOUT = { NODE_W: 224, NODE_H: 94, PARTNER_GAP: 56, SIBLING_GAP: 44, GEN_GAP: 180 };
const SVG_NS = 'http://www.w3.org/2000/svg';

const esc = (s) =>
  String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
const cap = (s) => (s ? s.charAt(0).toUpperCase() + s.slice(1) : '');

function initials(name) {
  const parts = String(name || '?').trim().split(/\s+/).filter(Boolean);
  if (!parts.length) return '?';
  if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
  return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
}
const year = (d) => (d && String(d).match(/^(\d{4})/) ? String(d).slice(0, 4) : d || '');

function lifespan(m) {
  const b = year(m.birthDate), d = year(m.deathDate);
  if (m.isLiving !== false) return b ? `b. ${b}` : 'Living';
  if (b && d) return `${b} – ${d}`;
  if (b) return `${b} – ?`;
  if (d) return `? – ${d}`;
  return 'Deceased';
}

const genderAccent = (g) => (g === 'female' ? 'bg-yellow-400' : g === 'male' ? 'bg-black dark:bg-white' : 'bg-neutral-400 dark:bg-neutral-500');
function avatarColors(m) {
  if (m.gender === 'female') return 'bg-yellow-400 text-black border-black';
  if (m.gender === 'male') return 'bg-black text-yellow-400 border-black dark:bg-white dark:text-black dark:border-white';
  return 'bg-neutral-200 text-black border-black dark:bg-neutral-800 dark:text-yellow-400 dark:border-neutral-600';
}

function badgeStyle(status) {
  switch (status) {
    case 'divorced': return 'bg-white dark:bg-black text-black dark:text-neutral-300 border-2 border-black dark:border-neutral-500';
    case 'partnered': return 'bg-yellow-400 text-black border-2 border-black';
    case 'widowed': return 'bg-neutral-200 dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 border-2 border-neutral-500';
    default: return 'bg-black dark:bg-yellow-400 text-yellow-400 dark:text-black border-2 border-black dark:border-yellow-400';
  }
}
function badgeIcon(status) {
  if (status === 'divorced') return `<svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>`;
  if (status === 'partnered') return `<svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 011.242 7.244l-4.5 4.5a4.5 4.5 0 01-6.364-6.364l1.757-1.757m13.35-.622l1.757-1.757a4.5 4.5 0 00-6.364-6.364l-4.5 4.5a4.5 4.5 0 001.242 7.244"/></svg>`;
  if (status === 'widowed') return `<svg class="w-3 h-3" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2l2.4 7.4H22l-6.2 4.5 2.4 7.4L12 16.8l-6.2 4.5 2.4-7.4L2 9.4h7.6z"/></svg>`;
  return `<svg class="w-3 h-3" fill="currentColor" viewBox="0 0 24 24"><path d="M11.645 20.91l-.007-.003-.022-.012a15.247 15.247 0 01-.383-.218 25.18 25.18 0 01-4.244-3.17C4.688 15.36 2.25 12.174 2.25 8.25 2.25 5.322 4.714 3 7.688 3A5.5 5.5 0 0112 5.052 5.5 5.5 0 0116.313 3c2.973 0 5.437 2.322 5.437 5.25 0 3.925-2.438 7.111-4.739 9.256a25.175 25.175 0 01-4.244 3.17 15.247 15.247 0 01-.383.219l-.022.012-.007.004-.003.001a.752.752 0 01-.704 0l-.003-.001z"/></svg>`;
}

function normalize(p) {
  const raw = JSON.parse(JSON.stringify(p || {}));
  const members = Array.isArray(raw.members) ? {} : raw.members || {};
  const unions = (raw.unions || []).map((u) => ({
    ...u,
    partnerIds: [...(u.partnerIds || [])],
    childrenIds: [...(u.childrenIds || [])],
  }));
  return { members, unions };
}

const emptyLayout = () => ({
  positions: {}, generations: {}, visibleIds: new Set(), genMarkers: [],
  hiddenAbove: {}, hiddenBelow: {}, bounds: { minX: 0, maxX: 0, minY: 0, maxY: 0 }, genCount: 0,
});

export default function treeCanvas(initialPayload, canEdit = false) {
  // Heavy / non-UI state lives in the closure so Alpine doesn't proxy it.
  let state = normalize(initialPayload);
  let selectedId = null;
  let layout = emptyLayout();
  const focusState = { memberId: null, maxUp: 6, maxDown: 6 };
  const view = { x: 0, y: 0, scale: 1, isDragging: false, isPinching: false, pinchDist: 0, pinchMidX: 0, pinchMidY: 0, startX: 0, startY: 0, moved: false };
  let self = null;
  const cleanups = [];

  const refs = () => self.$refs;
  const toast = (message, type = 'info') => self.$dispatch('toast', { message, type });
  const emit = (name, detail = {}) => self.$wire.dispatch(name, detail);

  // ---------------------------------------------------------------- relations
  const parentUnion = (id) => state.unions.find((u) => u.childrenIds.includes(id)) || null;
  const memberUnions = (id) => state.unions.filter((u) => u.partnerIds.includes(id));

  // ------------------------------------------------------------------- layout
  function computeLayout() {
    if (!Object.keys(state.members).length) { layout = emptyLayout(); return; }
    if (focusState.memberId && state.members[focusState.memberId]) {
      computeHourglass(focusState.memberId, focusState.maxUp, focusState.maxDown);
    } else {
      computeFull();
    }
  }

  function computeFull() {
    const allIds = Object.keys(state.members);
    const generations = {};
    const visited = new Set();

    allIds.forEach((startId) => {
      if (visited.has(startId)) return;
      const comp = [];
      generations[startId] = 0;
      visited.add(startId);
      const queue = [startId];
      while (queue.length) {
        const curr = queue.shift();
        comp.push(curr);
        const g = generations[curr];
        memberUnions(curr).forEach((u) => {
          u.partnerIds.forEach((pid) => { if (state.members[pid] && !visited.has(pid)) { visited.add(pid); generations[pid] = g; queue.push(pid); } });
          u.childrenIds.forEach((cid) => { if (state.members[cid] && !visited.has(cid)) { visited.add(cid); generations[cid] = g + 1; queue.push(cid); } });
        });
        const pu = parentUnion(curr);
        if (pu) {
          pu.partnerIds.forEach((pid) => { if (state.members[pid] && !visited.has(pid)) { visited.add(pid); generations[pid] = g - 1; queue.push(pid); } });
          pu.childrenIds.forEach((sid) => { if (state.members[sid] && !visited.has(sid)) { visited.add(sid); generations[sid] = g; queue.push(sid); } });
        }
      }
      const minG = Math.min(...comp.map((id) => generations[id]));
      comp.forEach((id) => { generations[id] -= minG; });
    });

    const visibleIds = new Set(allIds);
    finalize(assignCoordinates(visibleIds, generations, null), generations, visibleIds, {}, {}, false);
  }

  function computeHourglass(focalId, maxUp, maxDown) {
    const visibleIds = new Set([focalId]);
    const generations = { [focalId]: 0 };
    const hiddenAbove = {}, hiddenBelow = {};

    memberUnions(focalId).forEach((u) => u.partnerIds.forEach((pid) => {
      if (state.members[pid]) { visibleIds.add(pid); generations[pid] = 0; }
    }));

    let up = [focalId];
    for (let step = 1; step <= maxUp; step++) {
      const next = [];
      up.forEach((id) => {
        const pu = parentUnion(id);
        if (!pu) return;
        pu.partnerIds.forEach((pid) => {
          if (state.members[pid] && !visibleIds.has(pid)) { visibleIds.add(pid); generations[pid] = -step; next.push(pid); }
        });
      });
      up = next;
      if (!up.length) break;
    }

    visibleIds.forEach((id) => {
      const pu = parentUnion(id);
      if (!pu) return;
      const hidden = pu.partnerIds.filter((pid) => state.members[pid] && !visibleIds.has(pid));
      if (hidden.length) hiddenAbove[id] = hidden.length;
    });

    let down = [focalId];
    for (let step = 1; step <= maxDown; step++) {
      const next = [];
      down.forEach((id) => memberUnions(id).forEach((u) => u.childrenIds.forEach((cid) => {
        if (state.members[cid] && !visibleIds.has(cid)) {
          visibleIds.add(cid); generations[cid] = step; next.push(cid);
          memberUnions(cid).forEach((cu) => cu.partnerIds.forEach((pid) => {
            if (state.members[pid] && !visibleIds.has(pid)) { visibleIds.add(pid); generations[pid] = step; }
          }));
        }
      })));
      down = next;
      if (!down.length) break;
    }

    visibleIds.forEach((id) => {
      const hidden = new Set();
      memberUnions(id).forEach((u) => u.childrenIds.forEach((cid) => { if (state.members[cid] && !visibleIds.has(cid)) hidden.add(cid); }));
      if (hidden.size) hiddenBelow[id] = hidden.size;
    });

    finalize(assignCoordinates(visibleIds, generations, focalId), generations, visibleIds, hiddenAbove, hiddenBelow, true);
  }

  function assignCoordinates(visibleIds, generations, focalId) {
    const rows = {};
    visibleIds.forEach((id) => { const g = generations[id] ?? 0; (rows[g] ||= []).push(id); });
    const sortedGens = Object.keys(rows).map(Number).sort((a, b) => a - b);
    const positions = {};

    function buildUnits(ids) {
      const placed = new Set(), units = [], rowSet = new Set(ids);
      ids.forEach((id) => {
        if (placed.has(id)) return;
        const members = [id];
        placed.add(id);
        memberUnions(id).forEach((u) => u.partnerIds.forEach((pid) => {
          if (pid !== id && rowSet.has(pid) && !placed.has(pid)) { members.push(pid); placed.add(pid); }
        }));
        units.push({ members, width: members.length * LAYOUT.NODE_W + Math.max(0, members.length - 1) * LAYOUT.PARTNER_GAP });
      });
      return units;
    }

    function resolve(units) {
      units.sort((a, b) => a.desiredX - b.desiredX);
      let cursor = null;
      units.forEach((u) => {
        let left = u.desiredX - u.width / 2;
        if (cursor !== null && left < cursor) left = cursor;
        u.leftX = left;
        cursor = left + u.width + LAYOUT.SIBLING_GAP;
      });
    }

    function commit(units, g) {
      const y = g * LAYOUT.GEN_GAP;
      units.forEach((u) => { let x = u.leftX; u.members.forEach((id) => { positions[id] = { x, y }; x += LAYOUT.NODE_W + LAYOUT.PARTNER_GAP; }); });
    }

    // Pass 1: top-down, children under parents' midpoint
    sortedGens.forEach((g) => {
      const units = buildUnits(rows[g]);
      units.forEach((unit, idx) => {
        const xs = [];
        unit.members.forEach((mid) => { const pu = parentUnion(mid); if (pu) pu.partnerIds.forEach((pid) => { if (positions[pid]) xs.push(positions[pid].x + LAYOUT.NODE_W / 2); }); });
        if (xs.length) { unit.desiredX = xs.reduce((a, b) => a + b, 0) / xs.length; unit.anchored = true; }
        else { unit.desiredX = idx * (LAYOUT.NODE_W + LAYOUT.SIBLING_GAP); unit.anchored = false; }
      });
      resolve(units);
      if (!units.some((u) => u.anchored) && units.length) {
        const last = units[units.length - 1];
        const shift = -(units[0].leftX + last.leftX + last.width) / 2;
        units.forEach((u) => (u.leftX += shift));
      }
      commit(units, g);
    });

    // Pass 2: bottom-up, parents centred over children
    for (let i = sortedGens.length - 2; i >= 0; i--) {
      const g = sortedGens[i];
      const units = buildUnits(rows[g]);
      units.forEach((unit) => {
        const xs = [];
        unit.members.forEach((mid) => memberUnions(mid).forEach((u) => u.childrenIds.forEach((cid) => { if (positions[cid]) xs.push(positions[cid].x + LAYOUT.NODE_W / 2); })));
        unit.desiredX = xs.length ? xs.reduce((a, b) => a + b, 0) / xs.length : positions[unit.members[0]].x + unit.width / 2;
      });
      resolve(units);
      commit(units, g);
    }

    if (focalId && positions[focalId]) {
      const { x: dx, y: dy } = positions[focalId];
      Object.values(positions).forEach((p) => { p.x -= dx; p.y -= dy; });
    }
    return positions;
  }

  function finalize(positions, generations, visibleIds, hiddenAbove, hiddenBelow, isFocus) {
    let minX = Infinity, maxX = -Infinity, minY = Infinity, maxY = -Infinity;
    const genY = {};
    visibleIds.forEach((id) => {
      const p = positions[id];
      if (!p) return;
      minX = Math.min(minX, p.x); maxX = Math.max(maxX, p.x + LAYOUT.NODE_W);
      minY = Math.min(minY, p.y); maxY = Math.max(maxY, p.y + LAYOUT.NODE_H);
      genY[generations[id] ?? 0] = p.y;
    });
    if (!Number.isFinite(minX)) minX = maxX = minY = maxY = 0;
    const gens = Object.keys(genY).map(Number).sort((a, b) => a - b);
    layout = {
      positions, generations, visibleIds, hiddenAbove, hiddenBelow,
      genMarkers: isFocus ? gens.map((g) => ({ gen: g, x: minX - 24, y: genY[g] + LAYOUT.NODE_H / 2 })) : [],
      bounds: { minX, maxX, minY, maxY }, genCount: gens.length,
    };
  }

  // ---------------------------------------------------------------- rendering
  function renderAll() {
    computeLayout();
    renderStats();
    renderFocusBar();
    renderGenMarkers();
    renderConnectors();
    renderNodes();
  }

  function renderStats() {
    const total = Object.keys(state.members).length;
    const g = layout.genCount;
    self.isEmpty = total === 0;
    self.stats = focusState.memberId && state.members[focusState.memberId]
      ? `Showing ${layout.visibleIds.size} of ${total} Members • ${g} ${g === 1 ? 'Gen' : 'Gens'}`
      : `${total} ${total === 1 ? 'Member' : 'Members'} • ${g} ${g === 1 ? 'Generation' : 'Generations'}`;
  }

  function renderFocusBar() {
    const m = focusState.memberId ? state.members[focusState.memberId] : null;
    if (!m) { self.focus = { id: null, name: '', avatarHtml: '', up: 6, down: 6 }; return; }
    const avatarHtml = m.photo
      ? `<img src="${esc(m.photo)}" class="w-full h-full object-cover" />`
      : `<span class="w-full h-full flex items-center justify-center text-[10px] font-bold ${avatarColors(m)}">${esc(initials(m.name))}</span>`;
    self.focus = { id: m.id, name: m.name, avatarHtml, up: focusState.maxUp, down: focusState.maxDown };
  }

  function renderGenMarkers() {
    const layer = refs().markers;
    layer.innerHTML = '';
    if (!focusState.memberId) return;
    layout.genMarkers.forEach((gm) => {
      const el = document.createElement('div');
      el.style.left = `${gm.x}px`;
      el.style.top = `${gm.y}px`;
      const zero = gm.gen === 0;
      el.className = `gen-marker px-2.5 py-0.5 rounded-full text-[10px] font-bold tracking-wide border ${zero ? 'bg-yellow-400 text-black border-black' : 'bg-white dark:bg-ink-900 text-neutral-700 dark:text-neutral-300 border-black/25 dark:border-neutral-700'}`;
      el.textContent = zero ? 'Focus (0)' : gm.gen > 0 ? `Gen +${gm.gen}` : `Gen ${gm.gen}`;
      layer.appendChild(el);
    });
  }

  function renderConnectors() {
    const svg = refs().svg, badges = refs().badges;
    svg.innerHTML = '';
    badges.innerHTML = '';
    const path = (d, cls) => { const p = document.createElementNS(SVG_NS, 'path'); p.setAttribute('d', d); p.setAttribute('class', cls); return p; };
    const rowBus = {};

    state.unions.forEach((u) => {
      const partners = u.partnerIds.filter((id) => layout.positions[id]);
      const children = u.childrenIds.filter((id) => layout.positions[id]);
      if (!partners.length) return;
      let ox, oy, bottom;

      if (partners.length >= 2) {
        const sorted = [...partners].sort((a, b) => layout.positions[a].x - layout.positions[b].x);
        const pA = layout.positions[sorted[0]], pB = layout.positions[sorted[1]];
        const y = pA.y + LAYOUT.NODE_H / 2, x1 = pA.x + LAYOUT.NODE_W, x2 = pB.x;
        svg.appendChild(path(`M ${x1} ${y} L ${x2} ${y}`, `conn-${u.status || 'married'}`));
        ox = (x1 + x2) / 2; oy = y;
        bottom = Math.max(pA.y, pB.y) + LAYOUT.NODE_H;

        const badge = document.createElement('button');
        badge.type = 'button';
        badge.title = `${cap(u.status || 'married')}${u.marriageDate ? ' • ' + year(u.marriageDate) : ''}${canEdit ? ' (Click to edit)' : ''}`;
        badge.style.left = `${ox}px`;
        badge.style.top = `${oy}px`;
        badge.className = `union-badge w-6 h-6 rounded-full flex items-center justify-center text-[11px] border shadow-xs ${badgeStyle(u.status)}`;
        badge.innerHTML = badgeIcon(u.status);
        badge.addEventListener('click', (e) => { e.stopPropagation(); emit('union-selected', { id: u.id }); });
        badges.appendChild(badge);
      } else {
        const p = layout.positions[partners[0]];
        ox = p.x + LAYOUT.NODE_W / 2; oy = p.y + LAYOUT.NODE_H; bottom = oy;
      }

      if (children.length) {
        const key = Math.round(bottom);
        rowBus[key] = (rowBus[key] || 0) + 1;
        const offset = ((rowBus[key] - 1) % 4) * 7;
        const centers = children.map((cid) => ({ x: layout.positions[cid].x + LAYOUT.NODE_W / 2, y: layout.positions[cid].y }));
        const minChildY = Math.min(...centers.map((c) => c.y));
        const busY = bottom + Math.min(36, (minChildY - bottom) * 0.45) + offset;
        svg.appendChild(path(`M ${ox} ${oy} L ${ox} ${busY}`, 'conn-child'));
        const xs = [ox, ...centers.map((c) => c.x)];
        const minX = Math.min(...xs), maxX = Math.max(...xs);
        if (maxX > minX) svg.appendChild(path(`M ${minX} ${busY} L ${maxX} ${busY}`, 'conn-child'));
        centers.forEach((c) => svg.appendChild(path(`M ${c.x} ${busY} L ${c.x} ${c.y}`, 'conn-child')));
      }
    });
  }

  function renderNodes() {
    const layer = refs().nodes;
    layer.innerHTML = '';

    Object.values(state.members).forEach((m) => {
      if (!layout.visibleIds.has(m.id)) return;
      const pos = layout.positions[m.id];
      if (!pos) return;
      const selected = m.id === selectedId, focused = m.id === focusState.memberId;

      const card = document.createElement('div');
      card.dataset.id = m.id;
      card.style.left = `${pos.x}px`;
      card.style.top = `${pos.y}px`;
      card.className = `member-node rounded-xl bg-white dark:bg-ink-900 border-2 ${
        focused ? 'focused' : selected ? 'selected border-black dark:border-yellow-400'
        : 'border-black/80 dark:border-neutral-700 hover:border-black dark:hover:border-yellow-400 shadow-[2px_2px_0_0_rgba(0,0,0,0.12)] hover:shadow-[4px_4px_0_0_#000] dark:hover:shadow-[4px_4px_0_0_#facc15]'
      } cursor-pointer select-none`;

      const avatar = m.photo
        ? `<img src="${esc(m.photo)}" alt="${esc(m.name)}" class="w-11 h-11 rounded-full object-cover border-2 border-black dark:border-neutral-600 shrink-0" />`
        : `<div class="w-11 h-11 rounded-full border-2 flex items-center justify-center text-sm font-extrabold shrink-0 ${avatarColors(m)}">${esc(initials(m.name))}</div>`;
      const deceased = !m.isLiving ? `<span class="inline-block w-1.5 h-1.5 rounded-full bg-neutral-500 mr-1" title="Deceased"></span>` : '';
      const focusBadge = focused ? `<span class="absolute -top-2.5 right-2.5 px-2 py-0.5 rounded-full text-[9px] font-extrabold tracking-widest bg-yellow-400 text-black border border-black shadow-xs">FOCUS</span>` : '';
      const up = layout.hiddenAbove[m.id] || 0, down = layout.hiddenBelow[m.id] || 0;
      const topPill = up > 0 ? `<button data-expand="up" title="Show more ancestors" class="boundary-pill -top-6 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-yellow-400 hover:bg-yellow-300 text-black border border-black shadow-xs whitespace-nowrap">↑ +${up}</button>` : '';
      const bottomPill = down > 0 ? `<button data-expand="down" title="Show more descendants" class="boundary-pill -bottom-6 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-black dark:bg-yellow-400 hover:bg-neutral-800 dark:hover:bg-yellow-300 text-white dark:text-black border border-black shadow-xs whitespace-nowrap">↓ +${down}</button>` : '';

      const qa = 'px-2 sm:px-1.5 py-1 sm:py-0.5 rounded-full text-[11px] sm:text-[10px] font-bold text-black dark:text-white hover:bg-yellow-400 hover:text-black transition whitespace-nowrap';
      const editActions = canEdit
        ? `<button data-action="partner" class="${qa}">+ Partner</button><button data-action="child" class="${qa}">+ Child</button><button data-action="parent" class="${qa}">+ Parent</button>`
        : '';

      card.innerHTML = `
        ${topPill}${focusBadge}
        <div class="h-1.5 w-full rounded-t-[10px] ${genderAccent(m.gender)}"></div>
        <div class="p-3 flex items-center gap-3 h-[84px]">
          ${avatar}
          <div class="min-w-0 flex-1">
            <div class="font-bold text-sm text-black dark:text-white truncate leading-tight" title="${esc(m.name)}">${esc(m.name)}</div>
            <div class="text-[11px] font-medium text-neutral-600 dark:text-neutral-400 mt-0.5 flex items-center truncate">${deceased}${esc(lifespan(m))}</div>
            ${m.occupation ? `<div class="text-[11px] text-neutral-500 truncate mt-0.5">${esc(m.occupation)}</div>` : ''}
          </div>
        </div>
        <div class="node-quick-actions absolute -bottom-4 sm:-bottom-3.5 left-1/2 -translate-x-1/2 flex items-center gap-0.5 bg-white dark:bg-black border-2 border-black dark:border-yellow-400 rounded-full px-1.5 py-1 sm:py-0.5 shadow-[2px_2px_0_0_#000]">
          <button data-action="focus" title="Focus branch on ${esc(m.name)}" class="p-1.5 sm:p-1 rounded-full text-black dark:text-yellow-400 hover:bg-yellow-400 hover:text-black transition">
            <svg class="w-3.5 h-3.5 sm:w-3 sm:h-3" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="7"/><path stroke-linecap="round" d="M12 2v3m0 14v3M2 12h3m14 0h3"/><circle cx="12" cy="12" r="2" fill="currentColor"/></svg>
          </button>
          ${editActions}
        </div>
        ${bottomPill}`;

      card.addEventListener('click', (e) => {
        e.stopPropagation();
        const expand = e.target.closest('button[data-expand]');
        if (expand) {
          const dir = expand.dataset.expand;
          if (dir === 'up') setFocus(focusState.maxUp < 6 ? focusState.memberId : m.id, focusState.maxUp < 6 ? focusState.maxUp + 1 : focusState.maxUp, focusState.maxDown);
          else setFocus(focusState.maxDown < 6 ? focusState.memberId : m.id, focusState.maxUp, focusState.maxDown < 6 ? focusState.maxDown + 1 : focusState.maxDown);
          return;
        }
        const action = e.target.closest('button[data-action]');
        if (action) {
          if (action.dataset.action === 'focus') setFocus(m.id);
          else emit('member-action', { action: action.dataset.action, id: m.id });
          return;
        }
        select(m.id);
      });

      layer.appendChild(card);
    });
  }

  // ------------------------------------------------------------ select / focus
  function select(id) {
    selectedId = id;
    renderNodes();
    emit('member-selected', { id });
  }

  function deselect() {
    if (!selectedId) return;
    selectedId = null;
    renderNodes();
    emit('member-deselected');
  }

  function setFocus(id, up = focusState.maxUp, down = focusState.maxDown) {
    if (!state.members[id]) return;
    focusState.memberId = id;
    focusState.maxUp = Math.max(0, Math.min(6, up));
    focusState.maxDown = Math.max(0, Math.min(6, down));
    renderAll();
    fit();
    toast(`Focused on ${state.members[id].name} (${focusState.maxUp}↑ / ${focusState.maxDown}↓)`);
  }

  function exitFocus() {
    if (!focusState.memberId) return;
    focusState.memberId = null;
    renderAll();
    fit();
    toast('Showing full family tree');
  }

  function jumpTo(id) {
    if (!state.members[id]) return;
    if (focusState.memberId && !layout.visibleIds.has(id)) setFocus(id);
    const pos = layout.positions[id];
    if (!pos) return;
    const rect = refs().viewport.getBoundingClientRect();
    view.scale = Math.max(view.scale, 0.95);
    view.x = rect.width / 2 - (pos.x + LAYOUT.NODE_W / 2) * view.scale;
    view.y = rect.height / 2 - (pos.y + LAYOUT.NODE_H / 2) * view.scale;
    applyTransform();
    select(id);
    const card = refs().nodes.querySelector(`.member-node[data-id="${CSS.escape(id)}"]`);
    if (card) { card.classList.remove('node-highlight'); void card.offsetWidth; card.classList.add('node-highlight'); }
  }

  // ------------------------------------------------------------ pan / zoom
  function applyTransform() {
    refs().world.style.transform = `translate(${view.x}px, ${view.y}px) scale(${view.scale})`;
    const vp = refs().viewport;
    const grid = 24 * view.scale;
    vp.style.backgroundSize = `${grid}px ${grid}px`;
    vp.style.backgroundPosition = `${view.x}px ${view.y}px`;
    const pct = Math.round(view.scale * 100);
    if (self.zoomPct !== pct) self.zoomPct = pct;
  }

  function zoomAt(factor, cx, cy) {
    const rect = refs().viewport.getBoundingClientRect();
    const mx = cx - rect.left, my = cy - rect.top;
    const next = Math.min(2.2, Math.max(0.25, view.scale * factor));
    const ratio = next / view.scale;
    view.x = mx - (mx - view.x) * ratio;
    view.y = my - (my - view.y) * ratio;
    view.scale = next;
    applyTransform();
  }

  function fit() {
    const rect = refs().viewport.getBoundingClientRect();
    if (!Object.keys(state.members).length) { view.x = rect.width / 2; view.y = rect.height / 2; view.scale = 1; applyTransform(); return; }
    const { minX, maxX, minY, maxY } = layout.bounds;
    const w = Math.max(1, maxX - minX), h = Math.max(1, maxY - minY), pad = 80;
    const s = Math.min(1.15, Math.max(0.3, Math.min((rect.width - pad * 2) / w, (rect.height - pad * 2) / h)));
    view.scale = s;
    view.x = (rect.width - w * s) / 2 - minX * s;
    view.y = (rect.height - h * s) / 2 - minY * s;
    applyTransform();
  }

  function resetView() {
    const rect = refs().viewport.getBoundingClientRect();
    const { minX, maxX, minY, maxY } = layout.bounds;
    view.scale = 1;
    view.x = rect.width / 2 - (minX + maxX) / 2;
    view.y = rect.height / 2 - (minY + maxY) / 2;
    applyTransform();
  }

  function bindViewportEvents() {
    const vp = refs().viewport;
    const on = (target, type, fn, opts) => { target.addEventListener(type, fn, opts); cleanups.push(() => target.removeEventListener(type, fn, opts)); };

    on(vp, 'mousedown', (e) => {
      if (e.button !== 0) return;
      view.isDragging = true; view.moved = false;
      view.startX = e.clientX - view.x; view.startY = e.clientY - view.y;
      vp.classList.add('grabbing');
    });
    on(window, 'mousemove', (e) => {
      if (!view.isDragging) return;
      const nx = e.clientX - view.startX, ny = e.clientY - view.startY;
      if (Math.abs(nx - view.x) > 3 || Math.abs(ny - view.y) > 3) view.moved = true;
      view.x = nx; view.y = ny;
      applyTransform();
    });
    on(window, 'mouseup', () => { if (view.isDragging) { view.isDragging = false; vp.classList.remove('grabbing'); } });
    on(vp, 'click', () => { if (!view.moved) deselect(); });

    const dist = (a, b) => Math.hypot(b.clientX - a.clientX, b.clientY - a.clientY);
    const mid = (a, b) => ({ x: (a.clientX + b.clientX) / 2, y: (a.clientY + b.clientY) / 2 });

    on(vp, 'touchstart', (e) => {
      if (e.touches.length === 1) {
        view.isDragging = true; view.isPinching = false; view.moved = false;
        view.startX = e.touches[0].clientX - view.x; view.startY = e.touches[0].clientY - view.y;
      } else if (e.touches.length === 2) {
        view.isDragging = false; view.isPinching = true; view.moved = true;
        view.pinchDist = dist(e.touches[0], e.touches[1]);
        const m = mid(e.touches[0], e.touches[1]);
        view.pinchMidX = m.x; view.pinchMidY = m.y;
      }
    }, { passive: true });

    on(vp, 'touchmove', (e) => {
      if (view.isPinching && e.touches.length === 2) {
        e.preventDefault();
        const nd = dist(e.touches[0], e.touches[1]);
        const m = mid(e.touches[0], e.touches[1]);
        if (view.pinchDist > 0) {
          view.x += m.x - view.pinchMidX; view.y += m.y - view.pinchMidY;
          zoomAt(nd / view.pinchDist, m.x, m.y);
        }
        view.pinchDist = nd; view.pinchMidX = m.x; view.pinchMidY = m.y;
      } else if (view.isDragging && e.touches.length === 1) {
        const nx = e.touches[0].clientX - view.startX, ny = e.touches[0].clientY - view.startY;
        if (Math.abs(nx - view.x) > 4 || Math.abs(ny - view.y) > 4) view.moved = true;
        view.x = nx; view.y = ny;
        applyTransform();
      }
    }, { passive: false });

    on(vp, 'touchend', (e) => {
      if (e.touches.length === 1) {
        view.isPinching = false; view.isDragging = true;
        view.startX = e.touches[0].clientX - view.x; view.startY = e.touches[0].clientY - view.y;
      } else if (e.touches.length === 0) { view.isDragging = false; view.isPinching = false; }
    });

    on(vp, 'wheel', (e) => { e.preventDefault(); zoomAt(e.deltaY < 0 ? 1.1 : 0.9, e.clientX, e.clientY); }, { passive: false });
  }

  // ----------------------------------------------------------- public (Alpine)
  return {
    canEdit,
    stats: '',
    zoomPct: 100,
    isEmpty: Object.keys(state.members).length === 0,
    focus: { id: null, name: '', avatarHtml: '', up: 6, down: 6 },
    query: '',
    results: [],
    searchOpen: false,

    init() {
      self = this;
      this.$nextTick(() => {
        bindViewportEvents();
        renderAll();
        fit();
      });
    },

    destroy() { cleanups.forEach((fn) => fn()); },

    // Server pushed fresh data (after a Livewire save)
    load(payload) {
      const hadMembers = Object.keys(state.members).length > 0;
      state = normalize(payload);
      if (selectedId && !state.members[selectedId]) { selectedId = null; emit('member-deselected'); }
      if (focusState.memberId && !state.members[focusState.memberId]) focusState.memberId = null;
      renderAll();
      if (!hadMembers) fit();
    },

    // Livewire asks the canvas to select / centre a member (e.g. after creating one)
    reveal(id) { jumpTo(String(id)); },

    deselect,
    zoomIn() { const r = refs().viewport.getBoundingClientRect(); zoomAt(1.2, r.left + r.width / 2, r.top + r.height / 2); },
    zoomOut() { const r = refs().viewport.getBoundingClientRect(); zoomAt(0.83, r.left + r.width / 2, r.top + r.height / 2); },
    fit,
    resetView,
    exitFocus,
    stepFocus(dUp, dDown) { if (focusState.memberId) setFocus(focusState.memberId, focusState.maxUp + dUp, focusState.maxDown + dDown); },
    // Inspector asks to focus (or un-focus) a member's branch
    focusBranch(id) { id = String(id); if (focusState.memberId === id) exitFocus(); else setFocus(id); },
    preset(up, down) { if (focusState.memberId) setFocus(focusState.memberId, up, down); },
    addFirst() { emit('member-action', { action: 'create', id: null }); },

    runSearch() {
      const q = this.query.trim().toLowerCase();
      if (!q) { this.results = []; this.searchOpen = false; return; }
      this.results = Object.values(state.members)
        .filter((m) => m.name.toLowerCase().includes(q) || (m.occupation || '').toLowerCase().includes(q) || (m.location || '').toLowerCase().includes(q))
        .slice(0, 8)
        .map((m) => ({ id: m.id, name: m.name, initials: initials(m.name), avatarClass: avatarColors(m), photo: m.photo || '', sub: lifespan(m) + (m.occupation ? ' • ' + m.occupation : '') }));
      this.searchOpen = true;
    },

    pick(id) { this.searchOpen = false; this.query = ''; jumpTo(id); },
  };
}
