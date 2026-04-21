// ============================================================
// AuctionAtlas — Custom Calendar Engine v2
// ============================================================
(function() {
'use strict';

// ============================================================
// 1. CATEGORY DEFINITIONS
// ============================================================
var CATS = {
    property:   { label: 'Property',                   color: '#3b82f6', bg: 'rgba(59,130,246,0.15)',  bdr: 'rgba(59,130,246,0.4)',  lucide: 'M6 22V4a2 2 0 012-2h8a2 2 0 012 2v18zM2 22h20M14 22V14h-4v8' },
    land:       { label: 'Land & Farms',                color: '#10b981', bg: 'rgba(16,185,129,0.15)',  bdr: 'rgba(16,185,129,0.4)',  lucide: 'M7 17l9.2-9.2M17 17V7H7' },
    vehicles:   { label: 'Vehicles',                    color: '#f59e0b', bg: 'rgba(245,158,11,0.15)',  bdr: 'rgba(245,158,11,0.4)',  lucide: 'M5 17H3a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v9a2 2 0 01-2 2h-2M14 17H7M17 17a2 2 0 100-4 2 2 0 000 4M5 17a2 2 0 100-4 2 2 0 000 4' },
    agri:       { label: 'Agricultural & Livestock',    color: '#84cc16', bg: 'rgba(132,204,22,0.15)',  bdr: 'rgba(132,204,22,0.4)',  lucide: 'M11 20A7 7 0 0118 13c-3.866 0-7 3.134-7 7zM11 20A7 7 0 014 13c3.866 0 7 3.134 7 7zM11 4v16' },
    industrial: { label: 'Industrial & Mining',         color: '#f97316', bg: 'rgba(249,115,22,0.15)',  bdr: 'rgba(249,115,22,0.4)',  lucide: 'M2 20h20M4 20V10l4-4 4 4 4-4 4 4v10' },
    art:        { label: 'Art, Antiques & Collectibles',color: '#a78bfa', bg: 'rgba(167,139,250,0.15)', bdr: 'rgba(167,139,250,0.4)', lucide: 'M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125A1.64 1.64 0 0113.158 14h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z' },
    household:  { label: 'Household & Furniture',       color: '#2dd4bf', bg: 'rgba(45,212,191,0.15)',  bdr: 'rgba(45,212,191,0.4)',  lucide: 'M19 9V6a2 2 0 00-2-2H7a2 2 0 00-2 2v3m0 0H3a1 1 0 00-1 1v5a1 1 0 001 1h1v3h3v-3h8v3h3v-3h1a1 1 0 001-1v-5a1 1 0 00-1-1h-2z' },
    salvage:    { label: 'Salvage & Liquidation',       color: '#fb7185', bg: 'rgba(251,113,133,0.15)', bdr: 'rgba(251,113,133,0.4)', lucide: 'M7 19H4.815a1.83 1.83 0 01-1.57-2.163l2.9-12.2A2 2 0 018.09 3h7.82a2 2 0 011.94 1.637l2.9 12.2A1.83 1.83 0 0118.185 19H16M7 19l5 3 5-3M12 22V12M3.27 6.96L12 12.01l8.73-5.05' },
    gov:        { label: 'Government & Corporate',      color: '#94a3b8', bg: 'rgba(148,163,184,0.15)', bdr: 'rgba(148,163,184,0.4)', lucide: 'M3 22V12M21 22V12M12 22V12M2 12h20M12 2L2 7h20L12 2z' },
    general:    { label: 'General & Movable Assets',    color: '#e879f9', bg: 'rgba(232,121,249,0.15)', bdr: 'rgba(232,121,249,0.4)', lucide: 'M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16zM12 22V12M3.27 6.96L12 12.01l8.73-5.05' },
};
var ALL_CATS = Object.keys(CATS);

// ============================================================
// 2. STATE VARIABLES
// ============================================================
var today = new Date();
today.setHours(0,0,0,0);

var currentDate = new Date(today.getFullYear(), today.getMonth(), 1);
var dateFilter  = 'all';
var activeCats  = new Set(ALL_CATS);
var currentView = 'month';
var EVENTS      = [];

// ============================================================
// 3. CATEGORY DETECTION
// ============================================================
function detectCat(title, category) {
    var t = ((title || '') + ' ' + (category || '')).toLowerCase();
    if (/property|house|bedroom|flat|sectional|estate auction|repossess|bank instruct|deceased estate|insolvent estate|apartment|unit|dwelling|leisure res|investment property|commercial prop|retail prop/.test(t)) return 'property';
    if (/\bfarm\b|land|plot|hectare|\bha\b|smallholding|game farm|boerdery|country estate|agricultural land/.test(t)) return 'land';
    if (/vehicle|bakkie|truck|fleet|motor|auto|transport|\bcar\b|\bbus\b|\bvan\b|runner|repossessed vehicle|commercial vehicle/.test(t)) return 'vehicles';
    if (/livestock|cattle|sheep|goat|horse|\bagri\b|crop|grain|harvest|dairy|stud|poultry|wildlife|game auction/.test(t)) return 'agri';
    if (/mining|industrial|machinery|plant\b|equipment|excavat|crane|generator|compressor|forklift|factory|manufacturing|cnc|workshop/.test(t)) return 'industrial';
    if (/\bart\b|antique|jewel|collectable|vintage|numismatic|fine art|painting|ceramic|porcelain|sculpture|silver/.test(t)) return 'art';
    if (/furniture|household|lounge|kitchen|bedroom set|appliance|sofa|d[ée]cor|whitegoods/.test(t)) return 'household';
    if (/liquidation|salvage|scrap|business rescue|insolvency|insolvent|movable asset|clearance auction|winding up/.test(t)) return 'salvage';
    if (/government|municipal|corporate|surplus|state asset|\bsaps\b|department|council|public sector|municipality/.test(t)) return 'gov';
    return 'general';
}

// ============================================================
// 4. DATE HELPERS
// ============================================================
function parseDate(str) {
    if (!str) return null;
    var m = String(str).match(/^(\d{4})-(\d{1,2})-(\d{1,2})$/);
    if (m) {
        var d = new Date(+m[1], +m[2]-1, +m[3]);
        d.setHours(0,0,0,0);
        return d;
    }
    var ts = Date.parse(str);
    if (!isNaN(ts)) {
        var d2 = new Date(ts);
        d2.setHours(0,0,0,0);
        return d2;
    }
    return null;
}

function getDateRange(filter) {
    var now = new Date(); now.setHours(0,0,0,0);
    var dow = now.getDay();
    var mon = new Date(now); mon.setDate(now.getDate() - (dow === 0 ? 6 : dow - 1));
    var sun = new Date(mon); sun.setDate(mon.getDate() + 6);
    var nMon = new Date(mon); nMon.setDate(mon.getDate() + 7);
    var nSun = new Date(sun); nSun.setDate(sun.getDate() + 7);
    var mStart  = new Date(now.getFullYear(), now.getMonth(), 1);
    var mEnd    = new Date(now.getFullYear(), now.getMonth()+1, 0);
    var nmStart = new Date(now.getFullYear(), now.getMonth()+1, 1);
    var nmEnd   = new Date(now.getFullYear(), now.getMonth()+2, 0);
    switch(filter) {
        case 'today':      return { start: now,     end: now     };
        case 'this-week':  return { start: mon,     end: sun     };
        case 'next-week':  return { start: nMon,    end: nSun    };
        case 'this-month': return { start: mStart,  end: mEnd    };
        case 'next-month': return { start: nmStart, end: nmEnd   };
        case 'past':       return { start: new Date(2000,0,1), end: new Date(now.getTime() - 86400000) };
        default:           return { start: now, end: new Date(2099,0,1) };
    }
}

// ============================================================
// 5. LOAD AND PROCESS EVENTS
// ============================================================
function loadEvents(rawArray) {
    EVENTS = [];
    if (!rawArray || !Array.isArray(rawArray)) return;
    rawArray.forEach(function(e) {
        var parsed = {
            title:       e.title        || 'Auction',
            date:        parseDate(e.start),
            time:        e.time         || '',
            location:    e.location     || '',
            source:      e.source       || '',
            category:    e.category     || '',
            bidOnline:   e.bid_online   || false,
            rawCategory: e.raw_category || '',
            link:        e.link         || '',
        };
        if (parsed.date) {
            // PHP has already mapped the category — use it if valid,
            // fall back to JS detectCat only if PHP sent nothing recognisable
            parsed.detectedCat = (parsed.category && CATS[parsed.category])
                ? parsed.category
                : detectCat(parsed.title, parsed.rawCategory || parsed.category);
            EVENTS.push(parsed);
        }
    });
}

// ============================================================
// 6. FILTER HELPERS
// ============================================================
function getFilteredEvents() {
    var range = getDateRange(dateFilter);
    return EVENTS.filter(function(e) {
        if (!e.date) return false;
        if (e.date < range.start || e.date > range.end) return false;
        if (!activeCats.has(e.detectedCat)) return false;
        return true;
    });
}

function getEventsForDay(day) {
    var range = getDateRange(dateFilter);
    var dt = day.getTime();
    return EVENTS.filter(function(e) {
        if (!e.date) return false;
        if (e.date.getTime() !== dt) return false;
        if (e.date < range.start || e.date > range.end) return false;
        if (!activeCats.has(e.detectedCat)) return false;
        return true;
    });
}

// ============================================================
// 7. SVG HELPER
// ============================================================
function svgIcon(path, size) {
    size = size || 10;
    return '<svg width="' + size + '" height="' + size + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;display:block;"><path d="' + path + '"/></svg>';
}

// ============================================================
// 8. RENDER CATEGORY FILTERS
// ============================================================
function renderCatFilters() {
    var container = document.getElementById('aa-cat-filters');
    if (!container) return;
    var html = '<span style="font-size:0.65rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:.07em;margin-right:4px;flex-shrink:0;">Category:</span>';
    var allActive = activeCats.size === ALL_CATS.length;
    html += '<button data-cat="all" style="display:inline-flex;align-items:center;gap:4px;padding:4px 10px;border-radius:16px;border:1px solid ' + (allActive ? 'rgba(255,255,255,0.2)' : 'var(--bg-border)') + ';font-size:0.7rem;font-weight:600;cursor:pointer;background:' + (allActive ? 'rgba(255,255,255,0.1)' : 'transparent') + ';color:' + (allActive ? 'var(--text-primary)' : 'var(--text-muted)') + ';">' + svgIcon('M3 3h7v7H3zM14 3h7v7h-7zM14 14h7v7h-7zM3 14h7v7H3z', 10) + 'All</button>';
    ALL_CATS.forEach(function(cat) {
        var ci = CATS[cat];
        var on = activeCats.has(cat);
        html += '<button data-cat="' + cat + '" style="display:inline-flex;align-items:center;gap:4px;padding:4px 10px;border-radius:16px;border:1px solid ' + (on ? ci.bdr : 'var(--bg-border)') + ';font-size:0.7rem;font-weight:600;cursor:pointer;background:' + (on ? ci.bg : 'transparent') + ';color:' + (on ? ci.color : 'var(--text-muted)') + ';opacity:' + (on ? '1' : '0.45') + ';">' + svgIcon(ci.lucide, 10) + ci.label + '</button>';
    });
    container.innerHTML = html;
    container.querySelectorAll('button[data-cat]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var cat = btn.dataset.cat;
            if (cat === 'all') {
                if (activeCats.size === ALL_CATS.length) { activeCats = new Set(); }
                else { activeCats = new Set(ALL_CATS); }
            } else {
                if (activeCats.has(cat)) { activeCats.delete(cat); }
                else { activeCats.add(cat); }
            }
            render();
        });
    });
}

// ============================================================
// 9. RENDER LEGEND
// ============================================================
function renderLegend() {
    var el = document.getElementById('aa-legend');
    if (!el) return;
    var html = '<span style="font-size:0.65rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:.07em;margin-right:4px;">Categories:</span>';
    ALL_CATS.forEach(function(cat) {
        var ci = CATS[cat];
        html += '<div style="display:flex;align-items:center;gap:4px;font-size:0.7rem;color:var(--text-secondary);"><div style="width:14px;height:14px;border-radius:3px;background:' + ci.bg + ';border:1px solid ' + ci.bdr + ';display:flex;align-items:center;justify-content:center;color:' + ci.color + ';flex-shrink:0;">' + svgIcon(ci.lucide, 8) + '</div>' + ci.label + '</div>';
    });
    el.innerHTML = html;
}

// ============================================================
// 10. UPDATE COUNTS & SUMMARY
// ============================================================
function updateCounts() {
    var filters = ['all','today','this-week','next-week','this-month','next-month'];
    filters.forEach(function(f) {
        var el = document.getElementById('cnt-' + f);
        if (!el) return;
        var range = getDateRange(f);
        var count = EVENTS.filter(function(e) {
            return e.date && e.date >= range.start && e.date <= range.end && activeCats.has(e.detectedCat);
        }).length;
        el.textContent = count;
    });

    var visible = getFilteredEvents();
    var sumEl = document.getElementById('aa-summary');
    if (!sumEl) return;

    if (EVENTS.length === 0) {
        sumEl.innerHTML = '<span style="color:var(--text-muted);">No auction data loaded yet.</span>';
        return;
    }

    var todayCount = visible.filter(function(e) { return e.date.getTime() === today.getTime(); }).length;
    var upcoming = visible.filter(function(e) { return e.date > today; }).sort(function(a,b) { return a.date - b.date; });
    var nextDiff = upcoming.length > 0 ? Math.ceil((upcoming[0].date.getTime() - today.getTime()) / 86400000) : null;

    var html = '<strong style="color:var(--text-secondary);">' + visible.length + '</strong> auction' + (visible.length !== 1 ? 's' : '');
    if (todayCount > 0) html += ' &nbsp;·&nbsp; <strong style="color:var(--success);">' + todayCount + '</strong> today';
    if (nextDiff !== null && nextDiff > 0) html += ' &nbsp;·&nbsp; Next in <strong style="color:var(--text-secondary);">' + nextDiff + '</strong> day' + (nextDiff !== 1 ? 's' : '');
    if (visible.length === 0) html = '<span style="color:var(--text-muted);">No auctions match current filters</span>';
    sumEl.innerHTML = html;
}

// ============================================================
// 11. RENDER MONTH
// ============================================================
function renderMonth() {
    var dowEl = document.getElementById('aa-dow');
    var grid  = document.getElementById('aa-grid');
    var titleEl = document.getElementById('aa-title');
    if (dowEl) dowEl.style.display = 'grid';

    var y = currentDate.getFullYear();
    var m = currentDate.getMonth();
    if (titleEl) {
        titleEl.textContent = new Date(y, m, 1).toLocaleDateString('en-ZA', {month:'long', year:'numeric'});
    }

    var first = new Date(y, m, 1);
    var startDow = first.getDay();
    startDow = startDow === 0 ? 6 : startDow - 1;
    var daysInMo = new Date(y, m+1, 0).getDate();
    var prevDays = new Date(y, m, 0).getDate();
    var totalCells = Math.ceil((startDow + daysInMo) / 7) * 7;

    var html = '';
    for (var i = 0; i < totalCells; i++) {
        var day, isOther = false;
        if (i < startDow) {
            day = new Date(y, m-1, prevDays - startDow + i + 1); isOther = true;
        } else if (i >= startDow + daysInMo) {
            day = new Date(y, m+1, i - startDow - daysInMo + 1); isOther = true;
        } else {
            day = new Date(y, m, i - startDow + 1);
        }
        day.setHours(0,0,0,0);

        var isToday = day.getTime() === today.getTime();
        var dayEvts = getEventsForDay(day);

        var dayNumHtml = isToday
            ? '<div style="display:flex;justify-content:flex-end;margin-bottom:4px;"><span style="background:var(--accent);color:#fff;width:20px;height:20px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:0.68rem;font-weight:700;">' + day.getDate() + '</span></div>'
            : '<div style="text-align:right;font-size:0.75rem;color:var(--text-muted);margin-bottom:4px;padding-right:3px;">' + day.getDate() + '</div>';

        var MAX_SHOW = 3;
        var evtHtml = '';
        dayEvts.slice(0, MAX_SHOW).forEach(function(ev) {
            var ci = CATS[ev.detectedCat] || CATS.general;
            var timeStr = ev.time ? '<span style="font-size:0.59rem;opacity:0.75;flex-shrink:0;">' + ev.time + '</span>' : '';
            var evData = JSON.stringify({title:ev.title, date:ev.date.toLocaleDateString('en-ZA',{weekday:'short',day:'numeric',month:'short',year:'numeric'}), time:ev.time, location:ev.location, source:ev.source, cat:ev.detectedCat, link:ev.link}).replace(/'/g, '&#39;');
            evtHtml += '<div class="aa-ev-pill" data-ev=\'' + evData + '\' style="display:flex;align-items:center;gap:3px;border-radius:5px;padding:2px 5px 2px 3px;margin-bottom:2px;cursor:pointer;font-size:0.64rem;font-weight:600;line-height:1.3;overflow:hidden;border:1px solid ' + ci.bdr + ';background:' + ci.bg + ';color:' + ci.color + ';">' + svgIcon(ci.lucide, 9) + timeStr + '<span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;flex:1;">' + ev.title + '</span></div>';
        });
        if (dayEvts.length > MAX_SHOW) {
            evtHtml += '<div style="font-size:0.62rem;color:var(--text-muted);padding:1px 3px;cursor:pointer;">+' + (dayEvts.length - MAX_SHOW) + ' more</div>';
        }

        html += '<div style="min-height:88px;border-right:1px solid var(--bg-border);border-bottom:1px solid var(--bg-border);padding:6px 5px;' + (isOther ? 'opacity:0.3;' : '') + (isToday ? 'background:rgba(59,130,246,0.05);' : '') + '">' + dayNumHtml + evtHtml + '</div>';
    }
    if (grid) {
        grid.innerHTML = html;
        grid.querySelectorAll('.aa-ev-pill').forEach(function(pill) {
            pill.addEventListener('click', function() {
                try { openModal(JSON.parse(pill.dataset.ev.replace(/&#39;/g, "'"))); } catch(e) {}
            });
        });
    }
}

// ============================================================
// 12. RENDER LIST
// ============================================================
function renderList() {
    var dowEl  = document.getElementById('aa-dow');
    var grid   = document.getElementById('aa-grid');
    var titleEl = document.getElementById('aa-title');
    if (dowEl) dowEl.style.display = 'none';
    if (titleEl) titleEl.textContent = 'All auctions';

    var evts = getFilteredEvents().sort(function(a,b) { return a.date - b.date; });
    if (evts.length === 0) {
        if (grid) grid.innerHTML = '<div style="padding:56px 32px;text-align:center;color:var(--text-muted);font-size:0.875rem;">No auctions match the current filters.</div>';
        return;
    }

    var html = '';
    var lastDay = '';
    evts.forEach(function(ev) {
        var ds = ev.date.toLocaleDateString('en-ZA', {weekday:'long', day:'numeric', month:'long', year:'numeric'});
        var isToday = ev.date.getTime() === today.getTime();
        var isPast  = ev.date < today;
        var ci = CATS[ev.detectedCat] || CATS.general;
        if (ds !== lastDay) {
            html += '<div style="padding:10px 20px 6px;background:var(--bg-elevated);border-bottom:1px solid var(--bg-border);display:flex;align-items:center;gap:8px;flex-wrap:wrap;"><span style="font-size:0.82rem;font-weight:700;color:var(--text-primary);">' + ds + '</span>' + (isToday ? '<span style="background:var(--accent);color:#fff;font-size:0.62rem;font-weight:700;padding:2px 8px;border-radius:10px;">TODAY</span>' : '') + (isPast ? '<span style="background:var(--danger-subtle);color:var(--danger);font-size:0.62rem;font-weight:700;padding:2px 8px;border-radius:10px;">PAST</span>' : '') + '</div>';
            lastDay = ds;
        }
        var evData = JSON.stringify({title:ev.title, date:ds, time:ev.time, location:ev.location, source:ev.source, cat:ev.detectedCat, link:ev.link}).replace(/'/g, '&#39;');
        html += '<div class="aa-ev-pill" data-ev=\'' + evData + '\' style="display:flex;align-items:center;gap:14px;padding:12px 20px;border-bottom:1px solid var(--bg-border);cursor:pointer;' + (isPast ? 'opacity:0.55;' : '') + '"><div style="width:36px;height:36px;border-radius:9px;background:' + ci.bg + ';border:1px solid ' + ci.bdr + ';display:flex;align-items:center;justify-content:center;color:' + ci.color + ';flex-shrink:0;">' + svgIcon(ci.lucide, 16) + '</div><div style="flex:1;min-width:0;"><div style="font-size:0.85rem;font-weight:600;color:var(--text-primary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + ev.title + '</div><div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:3px;"><span style="background:' + ci.bg + ';color:' + ci.color + ';font-size:0.65rem;font-weight:700;padding:2px 8px;border-radius:10px;">' + ci.label + '</span>' + (ev.source ? '<span style="font-size:0.72rem;color:var(--text-muted);">' + ev.source + '</span>' : '') + (ev.location ? '<span style="font-size:0.72rem;color:var(--text-muted);">' + ev.location + '</span>' : '') + '</div></div>' + (ev.time ? '<div style="text-align:right;flex-shrink:0;"><div style="font-size:0.82rem;font-weight:700;color:' + ci.color + ';">' + ev.time + '</div><div style="font-size:0.62rem;color:var(--text-muted);">Start time</div></div>' : '') + '</div>';
    });
    if (grid) {
        grid.innerHTML = html;
        grid.querySelectorAll('.aa-ev-pill').forEach(function(pill) {
            pill.addEventListener('click', function() {
                try { openModal(JSON.parse(pill.dataset.ev.replace(/&#39;/g, "'"))); } catch(e) {}
            });
        });
    }
}

// ============================================================
// 13. MODAL
// ============================================================
function closeModal() {
    var modal = document.getElementById('aa-modal');
    if (modal) modal.style.display = 'none';
}

function openModal(ev) {
    var modal = document.getElementById('aa-modal');
    if (!modal) return;
    var ci = CATS[ev.cat] || CATS.general;
    var catEl = document.getElementById('aa-modal-cat');
    var titleEl = document.getElementById('aa-modal-title');
    var dateEl  = document.getElementById('aa-modal-date');
    var locEl   = document.getElementById('aa-modal-location');
    var srcEl   = document.getElementById('aa-modal-source');
    var linkEl  = document.getElementById('aa-modal-link');
    if (catEl) catEl.innerHTML = '<span style="display:inline-flex;align-items:center;gap:6px;background:' + ci.bg + ';border:1px solid ' + ci.bdr + ';border-radius:10px;padding:3px 10px;font-size:0.72rem;font-weight:700;color:' + ci.color + ';">' + svgIcon(ci.lucide, 12) + ' ' + ci.label + '</span>';
    if (titleEl) titleEl.textContent = ev.title;
    if (dateEl)  dateEl.textContent  = ev.date + (ev.time ? ' at ' + ev.time : '');
    if (locEl)   locEl.textContent   = ev.location || '';
    if (srcEl)   srcEl.textContent   = ev.source ? 'By ' + ev.source : '';
    var bidEl = document.getElementById('aa-modal-bid');
    if (bidEl) {
        if (ev.bidOnline) {
            bidEl.innerHTML = '<span style="display:inline-flex;align-items:center;gap:4px;background:var(--success-subtle);border:1px solid var(--success-border);border-radius:20px;padding:3px 10px;font-size:0.72rem;font-weight:700;color:var(--success);">&#10003; Online bidding available</span>';
            bidEl.style.display = 'block';
        } else {
            bidEl.style.display = 'none';
        }
    }
    if (linkEl) {
        if (ev.link) { linkEl.href = ev.link; linkEl.style.display = 'inline-flex'; }
        else { linkEl.style.display = 'none'; }
    }
    modal.style.display = 'flex';
}

// ============================================================
// 14. MAIN RENDER
// ============================================================
function render() {
    renderCatFilters();
    renderLegend();
    updateCounts();
    if (currentView === 'list') { renderList(); }
    else { renderMonth(); }
}

// ============================================================
// 15. EXPOSE EXTERNAL LOAD FUNCTION (for API fallback)
// ============================================================
window.__aaLoadEvents = function(rawArray) {
    loadEvents(rawArray);
    render();
};

// ============================================================
// 16. INIT ON DOM READY
// ============================================================
document.addEventListener('DOMContentLoaded', function() {

    // Load events from inline PHP data
    var raw = (typeof AA_EVENTS !== 'undefined' && Array.isArray(AA_EVENTS)) ? AA_EVENTS : [];
    loadEvents(raw);

    // If no inline events, fetch from API
    if (EVENTS.length === 0) {
        fetch('/api/calendar')
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data && data.length > 0) {
                    loadEvents(data);
                    render();
                }
            })
            .catch(function(err) { console.warn('Calendar API fallback:', err); });
    }

    // Wire up prev/next/today buttons
    var prevBtn  = document.getElementById('aa-prev');
    var nextBtn  = document.getElementById('aa-next');
    var todayBtn = document.getElementById('aa-today');
    if (prevBtn)  prevBtn.addEventListener('click',  function() { currentDate = new Date(currentDate.getFullYear(), currentDate.getMonth()-1, 1); render(); });
    if (nextBtn)  nextBtn.addEventListener('click',  function() { currentDate = new Date(currentDate.getFullYear(), currentDate.getMonth()+1, 1); render(); });
    if (todayBtn) todayBtn.addEventListener('click', function() { currentDate = new Date(today.getFullYear(), today.getMonth(), 1); render(); });

    // Wire up view buttons
    var viewsEl = document.getElementById('aa-views');
    if (viewsEl) {
        viewsEl.querySelectorAll('button[data-view]').forEach(function(btn) {
            btn.addEventListener('click', function() {
                currentView = btn.dataset.view;
                viewsEl.querySelectorAll('button').forEach(function(b) { b.style.background = 'transparent'; b.style.color = 'var(--text-muted)'; });
                btn.style.background = 'var(--accent)'; btn.style.color = '#fff';
                render();
            });
        });
    }

    // Wire up date filter tabs
    var dateFiltersEl = document.getElementById('aa-date-filters');
    if (dateFiltersEl) {
        dateFiltersEl.querySelectorAll('button[data-filter]').forEach(function(btn) {
            btn.addEventListener('click', function() {
                dateFilter = btn.dataset.filter;
                dateFiltersEl.querySelectorAll('button').forEach(function(b) {
                    b.style.background = 'transparent';
                    b.style.color = 'var(--text-muted)';
                    b.style.borderColor = 'var(--bg-border)';
                });
                btn.style.background = 'var(--accent)';
                btn.style.color = '#fff';
                btn.style.borderColor = 'var(--accent)';
                var now = new Date();
                if (dateFilter === 'next-month') { currentDate = new Date(now.getFullYear(), now.getMonth()+1, 1); }
                else if (dateFilter !== 'past')  { currentDate = new Date(now.getFullYear(), now.getMonth(), 1); }
                render();
            });
        });
    }

    // Wire up modal close
    var closeBtn = document.getElementById('aa-modal-close');
    var modalEl  = document.getElementById('aa-modal');
    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (modalEl)  modalEl.addEventListener('click', function(e) { if (e.target === modalEl) closeModal(); });

    // Initial render
    render();
});

})();