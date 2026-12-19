import { useState, useEffect, useMemo, useCallback, useRef } from 'react';
import { flushSync } from 'react-dom';
import axios from 'axios';
import { BASE_CSS as CSS } from './dashboardCss';
import { THEME_CSS } from './adminTheme';
import { THEMES_CSS } from './themeTokens';
import { readCachedCompany, cacheCompany, fetchCompany, saveCompany, inkFor, shrinkLogo } from './company';
import { THEMES, AUTO_THEME, ALL_THEMES, ACCENTS, ORBS, CYBER_PAL, customVars, CyberHud, MusicBg, DaftarBg } from './themeKit';
import {
    LayoutDashboard, GraduationCap, Users, BookOpen, Layers, Settings, LogOut,
    Search, Music, Plus, Pencil, X, Key, Trash2, Clock, Menu, Wallet, CheckCircle2, AlertCircle, Lock, Shield, CalendarDays, Sun, Moon, ChevronDown, Activity, Server, RefreshCw, Database, Download, Upload, Eye, EyeOff, User, Monitor, Zap, Sparkles, Contrast, Palette, Check, Maximize, Keyboard, Copy, SlidersHorizontal, Building2, Phone, Mail, MapPin, Globe, Clock3, Send
} from 'lucide-react';

const API = 'https://smart-edu-backend-vdcl.onrender.com/api';

const MENU = [
    { id: 'dashboard', label: 'Dashboard', icon: LayoutDashboard },
    { id: 'students', label: "O'quvchilar", icon: GraduationCap },
    { id: 'teachers', label: "O'qituvchilar", icon: Users },
    { id: 'courses', label: 'Kurslar', icon: BookOpen },
    { id: 'groups', label: 'Guruhlar', icon: Layers },
    { id: 'staff', label: 'Xodimlar va rollar', icon: Shield, owner: true },
    { id: 'settings', label: 'Sozlamalar', icon: Settings },
];
const ALL_PERMS = ['students.view', 'students.edit', 'teachers.view', 'teachers.edit', 'courses.view', 'courses.edit', 'groups.view', 'groups.edit'];
const PERM_SECTIONS = [['students', "O'quvchilar"], ['teachers', "O'qituvchilar"], ['courses', 'Kurslar'], ['groups', 'Guruhlar']];
const TEACHER_DEFAULT = ['students.view', 'groups.view', 'courses.view'];
const sameSet = (a, b) => a.length === b.length && a.every(x => b.includes(x));
const togglePermList = (list, perm) => {
    const set = new Set(list);
    const [sec, kind] = perm.split('.');
    if (set.has(perm)) { set.delete(perm); if (kind === 'view') set.delete(`${sec}.edit`); }
    else { set.add(perm); if (kind === 'edit') set.add(`${sec}.view`); }
    return [...set];
};
const effPerms = (u, fallback = []) => u.permissions ?? u.role?.permissions ?? fallback;
function PermMatrix({ value, onChange }) {
    return (
        <div className="perm-grid">
            <div className="perm-h"><span>Bo'lim</span><span>Ko'rish</span><span>Tahrirlash</span></div>
            {PERM_SECTIONS.map(([k, l]) => (
                <div className="perm-r" key={k}><b>{l}</b>
                    <label><input type="checkbox" checked={value.includes(`${k}.view`)} onChange={() => onChange(togglePermList(value, `${k}.view`))} /></label>
                    <label><input type="checkbox" checked={value.includes(`${k}.edit`)} onChange={() => onChange(togglePermList(value, `${k}.edit`))} /></label>
                </div>
            ))}
        </div>
    );
}
const readMe = () => { try { return JSON.parse(localStorage.getItem('me_cache') || 'null'); } catch { return null; } };

const DEFAULT_PREFS = { center: 'SmartEdu', range: 6, showCharts: true, showSchedule: true, showMonitor: true, showActivity: true, showRank: true, motion: true, hud: true, lessonMin: 90, autoRefresh: 0, customBg: '#1c2a3a', customAccent: '#ff8a3d', accent: 'theme', density: 'comfortable', tagline: 'Learning Center', company: { phone: '', email: '', address: '', website: '', hours: '', telegram: '', instagram: '' } };
const SOFT_PAL = ['#38bdf8', '#818cf8', '#34d399', '#fbbf24', '#f87171', '#a78bfa'];
const PALETTE = ['#38bdf8', '#818cf8', '#34d399', '#fbbf24', '#f87171', '#a78bfa'];
const FULL_MONTHS = ['Yanvar', 'Fevral', 'Mart', 'Aprel', 'May', 'Iyun', 'Iyul', 'Avgust', 'Sentabr', 'Oktabr', 'Noyabr', 'Dekabr'];
const MONTHS = ['Yan', 'Fev', 'Mar', 'Apr', 'May', 'Iyun', 'Iyul', 'Avg', 'Sen', 'Okt', 'Noy', 'Dek'];

const DAY_SETS = { toq: [1, 3, 5], juft: [2, 4, 6] };
function parseDays(str = '') {
    const s = String(str).toLowerCase();
    if (s.includes('har')) return [0, 1, 2, 3, 4, 5, 6];
    if (s.includes('toq')) return DAY_SETS.toq;
    if (s.includes('juft')) return DAY_SETS.juft;
    const names = { du: 1, dush: 1, se: 2, sesh: 2, ch: 3, chor: 3, pa: 4, pay: 4, ju: 5, jum: 5, sh: 6, shan: 6 };
    const set = new Set();
    s.split(/[^a-z']+/).forEach(w => {
        if (!w) return;
        if (names[w]) { set.add(names[w]); return; }
        const k = Object.keys(names).find(x => x.length >= 3 && w.startsWith(x));
        if (k) set.add(names[k]);
    });
    return [...set];
}
const toMin = (t) => { const [h, m] = String(t || '0:0').split(':'); return (+h || 0) * 60 + (+m || 0); };

const money = (n) => new Intl.NumberFormat('uz-UZ').format(n || 0);
const initials = (name = '') => name.split(' ').filter(Boolean).slice(0, 2).map(w => w[0].toUpperCase()).join('') || '?';

function timeAgo(iso) {
    const diff = Math.max(0, Date.now() - new Date(iso).getTime());
    const m = Math.floor(diff / 60000);
    if (m < 1) return 'hozir';
    if (m < 60) return `${m} daqiqa oldin`;
    const h = Math.floor(m / 60);
    if (h < 24) return `${h} soat oldin`;
    const d = Math.floor(h / 24);
    if (d < 30) return `${d} kun oldin`;
    return `${Math.floor(d / 30)} oy oldin`;
}


function Sparkline({ values, color }) {
    const w = 140, h = 40;
    const max = Math.max(...values, 1);
    const pts = values.map((v, i) => [(i / (values.length - 1)) * w, h - 4 - (v / max) * (h - 10)]);
    const line = pts.map((p, i) => `${i ? 'L' : 'M'}${p[0].toFixed(1)},${p[1].toFixed(1)}`).join(' ');
    return (
        <svg viewBox={`0 0 ${w} ${h}`} className="spark" preserveAspectRatio="none">
            <path d={`${line} L${w},${h} L0,${h} Z`} fill={color} opacity="0.12" />
            <path d={line} fill="none" stroke={color} strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" />
        </svg>
    );
}

function LineChart({ labels, series }) {
    const w = 640, h = 240, pl = 34, pr = 10, pt = 14, pb = 28;
    const max = Math.max(4, ...series.flatMap(s => s.values));
    const niceMax = Math.ceil(max / 4) * 4;
    const x = (i) => pl + (i / (labels.length - 1)) * (w - pl - pr);
    const y = (v) => pt + (1 - v / niceMax) * (h - pt - pb);
    const ticks = [0, 1, 2, 3, 4].map(i => (niceMax / 4) * i);
    return (
        <svg viewBox={`0 0 ${w} ${h}`} className="chart-svg">
            {ticks.map(t => (
                <g key={t}>
                    <line x1={pl} x2={w - pr} y1={y(t)} y2={y(t)} style={{ stroke: 'var(--grid)' }} strokeDasharray="3 4" />
                    <text x={pl - 8} y={y(t) + 4} textAnchor="end" fontSize="11" style={{ fill: 'var(--axis)' }}>{t}</text>
                </g>
            ))}
            {labels.map((l, i) => (
                <text key={l + i} x={x(i)} y={h - 8} textAnchor="middle" fontSize="11" style={{ fill: 'var(--axis)' }}>{l}</text>
            ))}
            {series.map(s => {
                const d = s.values.map((v, i) => `${i ? 'L' : 'M'}${x(i).toFixed(1)},${y(v).toFixed(1)}`).join(' ');
                return (
                    <g key={s.name}>
                        <path d={`${d} L${x(labels.length - 1)},${y(0)} L${x(0)},${y(0)} Z`} fill={s.color} opacity="0.12" />
                        <path d={d} fill="none" stroke={s.color} strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round" />
                        {s.values.map((v, i) => <circle key={i} cx={x(i)} cy={y(v)} r="3.5" style={{ fill: 'var(--dot)' }} stroke={s.color} strokeWidth="2" />)}
                    </g>
                );
            })}
        </svg>
    );
}

function Donut({ items, total, centerLabel }) {
    const r = 52, c = 2 * Math.PI * r;
    let offset = 0;
    return (
        <svg viewBox="0 0 140 140" className="donut">
            <circle cx="70" cy="70" r={r} fill="none" style={{ stroke: 'var(--grid)' }} strokeWidth="20" />
            {total > 0 && items.map((it, i) => {
                const len = (it.value / total) * c;
                const el = (
                    <circle key={it.label} cx="70" cy="70" r={r} fill="none" stroke={PALETTE[i % PALETTE.length]}
                        strokeWidth="20" strokeDasharray={`${len} ${c - len}`} strokeDashoffset={-offset}
                        transform="rotate(-90 70 70)" />
                );
                offset += len;
                return el;
            })}
            <text x="70" y="68" textAnchor="middle" fontSize="22" fontWeight="700" style={{ fill: 'var(--strong)' }}>{total}</text>
            <text x="70" y="86" textAnchor="middle" fontSize="11" style={{ fill: 'var(--axis)' }}>{centerLabel}</text>
        </svg>
    );
}

function AdminDashboard() {
    const [teachers, setTeachers] = useState([]);
    const [students, setStudents] = useState([]);
    const [courses, setCourses] = useState([]);
    const [groups, setGroups] = useState([]);
    const [loading, setLoading] = useState(true);
    const [loadError, setLoadError] = useState('');

    const [page, setPage] = useState('dashboard');
    const [query, setQuery] = useState('');
    const [sidebarOpen, setSidebarOpen] = useState(false);
    const [modal, setModal] = useState(null);
    const [returnTo, setReturnTo] = useState(null);
    const [searchOpen, setSearchOpen] = useState(false);
    const [toast, setToast] = useState(null);
    const [busy, setBusy] = useState(false);
    const [prefs, setPrefs] = useState(() => {
        try { return { ...DEFAULT_PREFS, ...JSON.parse(localStorage.getItem('admin_prefs') || '{}') }; } catch { return { ...DEFAULT_PREFS }; }
    });
    const setPref = (k, v) => setPrefs(p => {
        const n = { ...p, [k]: v };
        try { localStorage.setItem('admin_prefs', JSON.stringify(n)); } catch { /* ignore */ }
        return n;
    });
    const resetPrefs = () => {
        setPrefs({ ...DEFAULT_PREFS }); setRange(DEFAULT_PREFS.range);
        try { localStorage.removeItem('admin_prefs'); } catch { /* ignore */ }
    };
    const [range, setRange] = useState(() => {
        try { return JSON.parse(localStorage.getItem('admin_prefs') || '{}').range || DEFAULT_PREFS.range; } catch { return DEFAULT_PREFS.range; }
    });
    const [stuFilter, setStuFilter] = useState('all');
    const [pwConfirm, setPwConfirm] = useState('');
    const [showPw, setShowPw] = useState(false);
    const [tFilter, setTFilter] = useState('all');
    const [cFilter, setCFilter] = useState('all');
    const [cSort, setCSort] = useState('name');
    const [drawer, setDrawer] = useState(null);
    const [gDrawer, setGDrawer] = useState(null);
    const [me, setMe] = useState(readMe);
    const [roles, setRoles] = useState([]);
    const [staffList, setStaffList] = useState([]);
    const [newRole, setNewRole] = useState({ name: '', permissions: [] });
    const [newStaff, setNewStaff] = useState({ name: '', username: '', password: '', role_id: '', permissions: [] });
    const [pDrawer, setPDrawer] = useState(null);
    const [drawerTab, setDrawerTab] = useState('info');
    const [gFilter, setGFilter] = useState('all');
    const [acctOpen, setAcctOpen] = useState(false);
    const acctRef = useRef(null);
    const [coOpen, setCoOpen] = useState(false);
    const coRef = useRef(null);
    useEffect(() => {
        if (!coOpen) return undefined;
        const onDown = (e) => { if (coRef.current && !coRef.current.contains(e.target)) setCoOpen(false); };
        document.addEventListener('mousedown', onDown);
        document.addEventListener('touchstart', onDown);
        return () => { document.removeEventListener('mousedown', onDown); document.removeEventListener('touchstart', onDown); };
    }, [coOpen]);
    const searchRef = useRef(null);
    // Tashqariga bosilsa yoki sahifa almashsa menyu yopiladi
    useEffect(() => {
        if (!acctOpen) return undefined;
        const onDown = (e) => { if (acctRef.current && !acctRef.current.contains(e.target)) setAcctOpen(false); };
        document.addEventListener('mousedown', onDown);
        document.addEventListener('touchstart', onDown);
        return () => { document.removeEventListener('mousedown', onDown); document.removeEventListener('touchstart', onDown); };
    }, [acctOpen]);
    const [apiMs, setApiMs] = useState(null);
    const [lastSync, setLastSync] = useState(null);
    const [nowTick, setNowTick] = useState(() => Date.now());
    const [theme, setTheme] = useState(() => {
        try { const v = localStorage.getItem('admin_theme'); return ALL_THEMES.some(t => t.id === v) ? v : null; } catch { return null; }
    });
    const [preview, setPreview] = useState(null);
    const [sysDark, setSysDark] = useState(() => { try { return window.matchMedia('(prefers-color-scheme: dark)').matches; } catch { return true; } });
    useEffect(() => {
        try {
            const mq = window.matchMedia('(prefers-color-scheme: dark)');
            const on = (e) => setSysDark(e.matches);
            mq.addEventListener('change', on);
            return () => mq.removeEventListener('change', on);
        } catch { return undefined; }
    }, []);
    useEffect(() => { if (theme) { try { localStorage.setItem('admin_theme', theme); } catch { /* ignore */ } } }, [theme]);
    // Kompaniya: serverdan olinadi, yo'q bo'lsa oxirgi nusxa
    const [company, setCompany] = useState(readCachedCompany);
    const [coStatus, setCoStatus] = useState('');
    useEffect(() => {
        let alive = true;
        fetchCompany(API).then(c => { if (alive) { setCompany(c); cacheCompany(c); } }).catch(() => {});
        return () => { alive = false; };
    }, []);
    const coTimer = useRef(null);
    const setCo = (patch) => {
        if (!isOwner) return;
        setCompany(c => { const n = { ...c, ...patch }; cacheCompany(n); return n; });
        setCoStatus('saving');
        clearTimeout(coTimer.current);
        coTimer.current = setTimeout(async () => {
            try {
                const saved = await saveCompany(API, localStorage.getItem('token'), patch);
                cacheCompany(saved);
                setCoStatus('saved');
            } catch { setCoStatus('local'); }
        }, 700);
    };
    // Qaysi mavzular ruxsat etilgan
    const allowedThemes = ALL_THEMES.filter(t => t.group === 'work' || company.allow_special);
    const pickTheme = (id) => (allowedThemes.some(t => t.id === id) ? id : 'auto');
    const themeId = pickTheme(theme || company.default_theme || 'auto');
    const themeRef = useRef(themeId);
    themeRef.current = themeId;
    const allowedRef = useRef(allowedThemes);
    allowedRef.current = allowedThemes;
    const resolved = themeId === 'auto' ? (sysDark ? 'dark' : 'light') : themeId;
    const active = preview || resolved;
    // Mavzuni almashtirish: brauzer qo'llasa — bosilgan joydan doira bo'lib yoyiladi
    const applyTheme = (id, ev) => {
        setPreview(null);
        if (id === themeId) return;
        const run = () => flushSync(() => setTheme(id));
        let reduce = false;
        try { reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches; } catch { /* ignore */ }
        if (!document.startViewTransition || reduce || !prefs.motion) { run(); return; }
        const x = ev?.clientX ?? window.innerWidth / 2, y = ev?.clientY ?? window.innerHeight / 2;
        const r = Math.hypot(Math.max(x, window.innerWidth - x), Math.max(y, window.innerHeight - y));
        const vt = document.startViewTransition(run);
        vt.ready.then(() => document.documentElement.animate(
            { clipPath: [`circle(0px at ${x}px ${y}px)`, `circle(${r}px at ${x}px ${y}px)`] },
            { duration: 650, easing: 'cubic-bezier(.4,0,.2,1)', pseudoElement: '::view-transition-new(root)' }
        )).catch(() => {});
    };
    const cycleTheme = (ev) => applyTheme(allowedThemes[(allowedThemes.findIndex(t => t.id === themeId) + 1) % allowedThemes.length].id, ev);
    // "/" bosilsa qidiruvga o'tadi
    useEffect(() => {
        const onSlash = (e) => {
            const tag = (e.target.tagName || '').toLowerCase();
            if (['input', 'textarea', 'select'].includes(tag) || e.ctrlKey || e.metaKey || e.altKey) return;
            if (e.key === '/') { e.preventDefault(); searchRef.current?.focus(); }
            if (e.key === 't' || e.key === 'T') setTheme(allowedRef.current[(allowedRef.current.findIndex(t => t.id === themeRef.current) + 1) % allowedRef.current.length].id);
        };
        window.addEventListener('keydown', onSlash);
        return () => window.removeEventListener('keydown', onSlash);
    }, []);
    useEffect(() => { const id = setInterval(() => setNowTick(Date.now()), 60000); return () => clearInterval(id); }, []);

    const [newUser, setNewUser] = useState({ name: '', username: '', password: '', role: 'student' });
    const [newCourse, setNewCourse] = useState({ name: '', price: '', description: '' });
    const [newGroup, setNewGroup] = useState({ name: '', course_id: '', teacher_id: '', days: '', start_time: '' });
    const [pw, setPw] = useState({ old_password: '', new_password: '' });
    const [editId, setEditId] = useState(null);      // tahrirlanayotgan yozuv ID si (null = yangi yaratish)
    const [confirmDel, setConfirmDel] = useState(null); // { text, warn, onYes }

    // Kiber mavzu: katta, tez harakatlanuvchi neon sharlar (konteyner o'lchamiga qarab)
    const orbsBox = useRef(null);
    const orbRefs = useRef([]);
    useEffect(() => {
        if (active !== 'cyber') return undefined;
        let frameId;
        const start = performance.now();
        const animate = (now) => {
            const t = (now - start) / 1000;
            const box = orbsBox.current;
            if (box) {
                const W = box.clientWidth, H = box.clientHeight;
                ORBS.forEach((o, i) => {
                    const el = orbRefs.current[i];
                    if (!el) return;
                    const x = W * (o.x + Math.sin(t * o.sx + o.ph) * o.ax);
                    const y = H * (o.y + Math.cos(t * o.sy + o.ph) * o.ay);
                    const sc = 1 + Math.sin(t * o.sx * 1.7 + o.ph) * 0.18;
                    el.style.transform = `translate3d(${x - o.size / 2}px, ${y - o.size / 2}px, 0) scale(${sc})`;
                });
            }
            frameId = requestAnimationFrame(animate);
        };
        frameId = requestAnimationFrame(animate);
        return () => cancelAnimationFrame(frameId);
    }, [active, prefs.motion]);

    const brandHex = /^#[0-9a-fA-F]{6}$/.test(company.brand_color || '') ? company.brand_color : null;
    const accentPick = prefs.accent === 'theme'
        ? (brandHex ? { hex: brandHex, ink: inkFor(brandHex) } : null)   // standart: kompaniya brend rangi
        : ACCENTS.find(a => a.id === prefs.accent);
    const accentOn = active !== 'cyber' && active !== 'custom' && accentPick && accentPick.hex;
    const accentHex = accentOn ? accentPick.hex : active === 'custom' ? prefs.customAccent : (THEMES.find(t => t.id === active)?.hex || '#7c93ff');
    PALETTE.splice(0, PALETTE.length, ...(active === 'cyber' ? CYBER_PAL : [accentHex, ...SOFT_PAL.slice(1)]));
    const token = localStorage.getItem('token');
    const headers = useMemo(() => ({ Authorization: `Bearer ${token}` }), [token]);

    const perms = me?.permissions || [];
    const isOwner = !!me?.is_owner;
    const can = (p) => perms.includes(p);
    const roleLabel = !me ? 'Administrator' : me.kind === 'owner' ? 'Owner' : me.kind === 'teacher' ? "O'qituvchi" : (me.role_name || 'Xodim');
    useEffect(() => {
        let alive = true;
        axios.get(`${API}/me`, { headers }).then(r => {
            if (!alive) return;
            setMe(r.data);
            try { localStorage.setItem('me_cache', JSON.stringify(r.data)); } catch { /* ignore */ }
        }).catch(() => {
            // Eski backend (/me yo'q): administrator to'liq huquqli deb olinadi
            if (alive && localStorage.getItem('role') === 'admin') setMe(m => m || { kind: 'owner', is_owner: true, permissions: ALL_PERMS, role_name: null });
        });
        return () => { alive = false; };
    }, [headers]);

    let adminName = 'Admin';
    try { adminName = JSON.parse(localStorage.getItem('user') || '{}')?.name || 'Admin'; } catch { /* ignore */ }

    const notify = (text, type = 'ok') => {
        setToast({ text, type });
        setTimeout(() => setToast(null), 3500);
    };

    const fetchData = useCallback(async () => {
        const t0 = performance.now();
        try {
            const needUsers = perms.includes('students.view') || perms.includes('teachers.view');
            const [users, edu, grp] = await Promise.all([
                needUsers ? axios.get(`${API}/admin/users`, { headers }) : Promise.resolve({ data: {} }),
                axios.get(`${API}/courses`, { headers }),
                axios.get(`${API}/groups`, { headers }),
            ]);
            setTeachers(users.data?.teachers || []);
            setStudents(users.data?.students || []);
            setCourses(Array.isArray(edu.data) ? edu.data : []);
            setGroups(Array.isArray(grp.data) ? grp.data : []);
            setApiMs(Math.round(performance.now() - t0));
            setLastSync(new Date());
            setLoadError('');
        } catch (error) {
            setLoadError(error.response?.data?.message || error.message);
        } finally {
            setLoading(false);
        }
    }, [headers, perms.join(',')]);

    useEffect(() => { fetchData(); }, [fetchData]);
    useEffect(() => {
        if (!prefs.autoRefresh) return undefined;
        const id = setInterval(fetchData, prefs.autoRefresh * 60000);
        return () => clearInterval(id);
    }, [prefs.autoRefresh, fetchData]);

    const escRef = useRef(null);
    useEffect(() => {
        const onKey = (e) => { if (e.key === 'Escape') { if (escRef.current && escRef.current()) return; setPDrawer(null); setGDrawer(null); setDrawer(null); setModal(null); setEditId(null); setConfirmDel(null); setReturnTo(null); setSearchOpen(false); setAcctOpen(false); setCoOpen(false); } };
        window.addEventListener('keydown', onKey);
        return () => window.removeEventListener('keydown', onKey);
    }, []);

    const lastRes = useRef(null);
    const [inviteInfo, setInviteInfo] = useState(null);
    const showInvite = (inv, name) => { if (inv) setInviteInfo({ ...inv, name }); };
    const run = async (fn, okText, errText) => {
        setBusy(true);
        try { lastRes.current = await fn(); notify(okText); return true; }
        catch (e) { notify(e.response?.data?.message || errText, 'err'); return false; }
        finally { setBusy(false); }
    };

    const createUser = async (e) => {
        e.preventDefault();
        const ok = editId
            ? await run(() => axios.put(`${API}/admin/users/${newUser.role}/${editId}`, { name: newUser.name, username: newUser.username, email: newUser.email || null, password: newUser.password || null, role_id: newUser.role_id || null, permissions: newUser.role === 'teacher' ? (sameSet(newUser.permissions || [], roles.find(r => String(r.id) === String(newUser.role_id))?.permissions || (newUser.role_id ? [] : TEACHER_DEFAULT)) ? null : newUser.permissions) : undefined }, { headers }),
                "Ma'lumotlar yangilandi", 'Saqlashda xatolik')
            : await run(() => axios.post(`${API}/admin/create-user`, { ...newUser, password: newUser.password || null, email: newUser.email || null }, { headers }),
                'Profil yaratildi', 'Profil yaratishda xatolik');
        if (ok) { if (!editId) showInvite(lastRes.current?.data?.invite, newUser.name); setModal(editId ? null : returnTo); setEditId(null); setReturnTo(null); setNewUser({ name: '', username: '', password: '', email: '', role: 'student' }); fetchData(); }
    };
    const createCourse = async (e) => {
        e.preventDefault();
        const ok = editId
            ? await run(() => axios.put(`${API}/admin/courses/${editId}`, { ...newCourse, price: Number(newCourse.price) }, { headers }), 'Kurs yangilandi', 'Saqlashda xatolik')
            : await run(() => axios.post(`${API}/admin/courses`, newCourse, { headers }), "Kurs qo'shildi", "Kurs qo'shishda xatolik");
        if (ok) { setModal(editId ? null : returnTo); setEditId(null); setReturnTo(null); setNewCourse({ name: '', price: '', description: '' }); fetchData(); }
    };
    const createGroup = async (e) => {
        e.preventDefault();
        const body = { ...newGroup, start_time: String(newGroup.start_time).slice(0, 5) };
        const ok = editId
            ? await run(() => axios.put(`${API}/admin/groups/${editId}`, body, { headers }), 'Guruh yangilandi', 'Saqlashda xatolik')
            : await run(() => axios.post(`${API}/admin/groups`, newGroup, { headers }), 'Guruh yaratildi', 'Guruh yaratishda xatolik');
        if (ok) { setModal(null); setEditId(null); setNewGroup({ name: '', course_id: '', teacher_id: '', days: '', start_time: '' }); fetchData(); }
    };
    const resetPassword = async (id, role, name) => {
        const np = prompt(`"${name}" uchun yangi parol (kamida 3 ta belgi):`);
        if (np === null) return;
        if (np.trim().length < 3) return notify("Parol kamida 3 ta belgi bo'lsin", 'err');
        run(() => axios.post(`${API}/admin/reset-password`, { id, role, new_password: np }, { headers }),
            'Parol yangilandi', 'Parolni yangilashda xatolik');
    };
    // Tahrirlash oynasini ochish
    const loadStaff = useCallback(async () => {
        if (!isOwner) return;
        try {
            const [r, st] = await Promise.all([axios.get(`${API}/admin/roles`, { headers }), axios.get(`${API}/admin/staff`, { headers })]);
            setRoles(r.data?.roles || []);
            setStaffList(Array.isArray(st.data) ? st.data : []);
        } catch (e) { notify(e.response?.data?.message || "Xodimlarni yuklab bo'lmadi", 'err'); }
    }, [isOwner, headers]);
    useEffect(() => { if (page === 'staff') loadStaff(); }, [page, loadStaff]);
    const saveRole = async (e) => {
        e.preventDefault();
        const body = { name: newRole.name, permissions: newRole.permissions };
        const ok = editId
            ? await run(() => axios.put(`${API}/admin/roles/${editId}`, body, { headers }), 'Rol yangilandi', 'Saqlashda xatolik')
            : await run(() => axios.post(`${API}/admin/roles`, body, { headers }), "Rol qo'shildi", "Rol qo'shishda xatolik");
        if (ok) { setModal(null); setEditId(null); loadStaff(); }
    };
    const saveStaff = async (e) => {
        e.preventDefault();
        const rp = roles.find(r => String(r.id) === String(newStaff.role_id))?.permissions || [];
        const body = { name: newStaff.name, username: newStaff.username, email: newStaff.email || null, role_id: newStaff.role_id || null, password: newStaff.password || null, permissions: sameSet(newStaff.permissions || [], rp) ? null : newStaff.permissions };
        const ok = editId
            ? await run(() => axios.put(`${API}/admin/staff/${editId}`, body, { headers }), 'Xodim yangilandi', 'Saqlashda xatolik')
            : await run(() => axios.post(`${API}/admin/staff`, { ...body, password: newStaff.password || null }, { headers }), "Xodim qo'shildi", "Xodim qo'shishda xatolik");
        if (ok) { if (!editId) showInvite(lastRes.current?.data?.invite, newStaff.name); setModal(null); setEditId(null); loadStaff(); }
    };
    const resendInvite = async (kind, u) => {
        const ok = await run(() => axios.post(`${API}/admin/invite/${kind}/${u.id}`, u.email ? {} : { email: window.prompt('Email manzilini kiriting') }, { headers }), 'Taklif tayyorlandi', 'Taklif yuborilmadi');
        if (ok) { showInvite(lastRes.current?.data, u.name); loadStaff(); }
    };
    const togglePerm = (perm) => setNewRole({ ...newRole, permissions: togglePermList(newRole.permissions, perm) });
    const openEditUser = (u, role) => { setEditId(u.id); setNewUser({ name: u.name, username: u.username, password: '', email: u.email || '', role, role_id: u.role_id || '', permissions: effPerms(u, role === 'teacher' ? TEACHER_DEFAULT : []) }); if (role === 'teacher' && isOwner) loadStaff(); setModal(role); };
    const openEditCourse = (c) => { setEditId(c.id); setNewCourse({ name: c.name, price: c.price, description: c.description || '' }); setModal('course'); };
    const openGroupDrawer = (g, tab = 'info') => setGDrawer({ id: g.id, tab, add: new Set(), q: '' });
    const putGroupStudents = async (g, ids, okText) => {
        const ok = await run(() => axios.put(`${API}/admin/groups/${g.id}/students`, { student_ids: ids }, { headers }), okText, 'Saqlashda xatolik');
        if (ok) { setGDrawer(d => d && { ...d, add: new Set() }); fetchData(); }
    };
    const openEditGroup = (g) => { setEditId(g.id); setNewGroup({ name: g.name, course_id: g.course_id, teacher_id: g.teacher_id, days: g.days, start_time: String(g.start_time).slice(0, 5) }); setModal('group'); };
    // O'chirish: dastur ichidagi tasdiqlash oynasi orqali
    const askDelete = (text, warn, url, okText) => setConfirmDel({
        text, warn,
        onYes: async () => {
            const ok = await run(() => axios.delete(url, { headers }), okText, "O'chirishda xatolik");
            if (ok) { setConfirmDel(null); fetchData(); }
        },
    });
    const deleteRole = (r) => setConfirmDel({ text: `"${r.name}" rolini o'chirmoqchimisiz?`, warn: r.users_count ? `Bu rolda ${r.users_count} ta xodim bor. Avval ularni boshqa rolga o'tkazing.` : '', onYes: async () => { const ok = await run(() => axios.delete(`${API}/admin/roles/${r.id}`, { headers }), "Rol o'chirildi", "O'chirishda xatolik"); if (ok) { setConfirmDel(null); loadStaff(); } } });
    const deleteStaff = (u) => setConfirmDel({ text: `"${u.name}" xodimini o'chirmoqchimisiz?`, warn: '', onYes: async () => { const ok = await run(() => axios.delete(`${API}/admin/staff/${u.id}`, { headers }), "Xodim o'chirildi", "O'chirishda xatolik"); if (ok) { setConfirmDel(null); loadStaff(); } } });
    const deleteUser = (id, role, name) => {
        const n = role === 'teacher' ? groups.filter(g => String(g.teacher_id) === String(id)).length : 0;
        askDelete(`"${name}" profilini o'chirmoqchimisiz?`, n ? `Diqqat: bu o'qituvchining ${n} ta guruhi ham o'chib ketadi.` : '', `${API}/admin/users/${role}/${id}`, "Profil o'chirildi");
    };
    const deleteCourse = (c) => {
        const n = groups.filter(g => String(g.course_id) === String(c.id)).length;
        askDelete(`"${c.name}" kursini o'chirmoqchimisiz?`, n ? `Diqqat: bu kursning ${n} ta guruhi ham o'chib ketadi.` : '', `${API}/admin/courses/${c.id}`, "Kurs o'chirildi");
    };
    const deleteGroup = (g) => askDelete(`"${g.name}" guruhini o'chirmoqchimisiz?`, '', `${API}/admin/groups/${g.id}`, "Guruh o'chirildi");
    const changePassword = async (e) => {
        e.preventDefault();
        if (pw.new_password !== pwConfirm) return notify('Yangi parollar bir xil emas', 'err');
        if (pw.new_password === pw.old_password) return notify('Yangi parol eskisidan farq qilsin', 'err');
        const ok = await run(() => axios.post(`${API}/user/change-password`, pw, { headers }),
            "Parol o'zgardi, qaytadan kiring", "Parolni o'zgartirib bo'lmadi");
        if (ok) { localStorage.clear(); setTimeout(() => window.location.replace('/login'), 1200); }
    };
    const logout = () => { ['token', 'role', 'user', 'me_cache'].forEach(k => { try { localStorage.removeItem(k); } catch { /* ignore */ } }); window.location.replace('/'); };

    const stats = useMemo(() => {
        const now = new Date();
        const keys = Array.from({ length: 12 }, (_, i) => {
            const d = new Date(now.getFullYear(), now.getMonth() - 11 + i, 1);
            return { y: d.getFullYear(), m: d.getMonth() };
        });
        const bucket = (list) => keys.map(k => list.filter(it => {
            const d = new Date(it.created_at);
            return d.getFullYear() === k.y && d.getMonth() === k.m;
        }).length);
        const byCourse = courses
            .map(c => ({ label: c.name, value: groups.filter(g => g.course_id === c.id).length }))
            .filter(x => x.value > 0);
        const teacherLoad = teachers
            .map(t => ({ ...t, count: groups.filter(g => g.teacher_id === t.id).length }))
            .sort((a, b) => b.count - a.count).slice(0, 5);
        const avgPrice = courses.length ? Math.round(courses.reduce((s, c) => s + Number(c.price || 0), 0) / courses.length) : 0;
        const activity = [
            ...students.map(s => ({ t: s.created_at, color: PALETTE[2], to: 'students', title: "Yangi o'quvchi qo'shildi", sub: s.username || s.name })),
            ...teachers.map(s => ({ t: s.created_at, color: PALETTE[1], to: 'teachers', title: "Yangi o'qituvchi qo'shildi", sub: s.username || s.name })),
            ...courses.map(s => ({ t: s.created_at, color: PALETTE[3], to: 'courses', title: "Yangi kurs qo'shildi", sub: s.name })),
            ...groups.map(s => ({ t: s.created_at, color: PALETTE[0], to: 'groups', title: 'Yangi guruh ochildi', sub: s.name })),
        ].filter(a => a.t).sort((a, b) => new Date(b.t) - new Date(a.t)).slice(0, 6);
        return {
            labels: keys.map(k => MONTHS[k.m]).slice(-range),
            range: `${FULL_MONTHS[keys[12 - range].m]} — ${FULL_MONTHS[keys[11].m]}, ${keys[11].y}`,
            studentSeries: bucket(students).slice(-range),
            teacherSeries: bucket(teachers).slice(-range),
            studentSpark: bucket(students).slice(-6),
            teacherSpark: bucket(teachers).slice(-6),
            courseSpark: bucket(courses).slice(-6),
            groupSpark: bucket(groups).slice(-6),
            byCourse, teacherLoad, avgPrice, activity,
        };
    }, [students, teachers, courses, groups, range]);

    // Bugungi darslar (haqiqiy guruhlar jadvalidan)
    const todayLessons = useMemo(() => {
        const nd = new Date(nowTick);
        const dow = nd.getDay();
        const nowMin = nd.getHours() * 60 + nd.getMinutes();
        return groups
            .filter(g => parseDays(g.days).includes(dow))
            .map(g => {
                const st = toMin(g.start_time);
                const status = nowMin >= st + prefs.lessonMin ? 'done' : nowMin >= st ? 'live' : st - nowMin <= 60 ? 'soon' : 'later';
                return { id: g.id, time: String(g.start_time).slice(0, 5), st, name: g.name, sub: [g.course?.name, g.teacher?.name].filter(Boolean).join(' · '), status };
            })
            .sort((a, b) => a.st - b.st);
    }, [groups, nowTick, prefs.lessonMin]);
    const STATUS_TXT = { done: 'TUGAGAN', live: 'JARAYONDA', soon: 'TEZ ORADA', later: 'REJADA' };

    const q = query.trim().toLowerCase();
    const match = (...vals) => !q || vals.some(v => String(v ?? '').toLowerCase().includes(q));
    const fStudents = students.filter(s => match(s.name, s.username));
    const fTeachers = teachers.filter(s => match(s.name, s.username));
    const fCourses = courses.filter(c => match(c.name));
    const fGroups = groups.filter(g => match(g.name, g.course?.name, g.teacher?.name, g.days));

    const FULL = ['Yanvar', 'Fevral', 'Mart', 'Aprel', 'May', 'Iyun', 'Iyul', 'Avgust', 'Sentabr', 'Oktabr', 'Noyabr', 'Dekabr'];
    const nowD = new Date();
    const today = `${nowD.getDate()}-${FULL[nowD.getMonth()].toLowerCase()}, ${nowD.getFullYear()}`;
    const current = MENU.find(m => m.id === page);

    const go = (id, text = '') => { setAcctOpen(false); setCoOpen(false); setPage(id); setQuery(text); setSidebarOpen(false); setSearchOpen(false); };
    // Saqlanmagan o'zgarishlar himoyasi
    const [confirmDiscard, setConfirmDiscard] = useState(false);
    const snapRef = useRef(null);
    const formFor = (m) => (m === 'student' || m === 'teacher') ? newUser : m === 'course' ? newCourse : m === 'group' ? newGroup : m === 'role' ? newRole : m === 'staff' ? newStaff : null;
    // eslint-disable-next-line react-hooks/exhaustive-deps
    useEffect(() => { const f = formFor(modal); snapRef.current = f ? JSON.stringify(f) : null; setConfirmDiscard(false); }, [modal]);
    const isDirty = () => { const f = formFor(modal); return !!f && snapRef.current !== null && JSON.stringify(f) !== snapRef.current; };
    const hardClose = () => { setConfirmDiscard(false); setModal(null); setReturnTo(null); setEditId(null); setConfirmDel(null); };
    const closeModal = () => { if (isDirty()) setConfirmDiscard(true); else hardClose(); };
    escRef.current = () => {
        if (confirmDiscard) { setConfirmDiscard(false); return true; }
        if (modal && !confirmDel && isDirty()) { setConfirmDiscard(true); return true; }
        return false;
    };
    useEffect(() => {
        const h = (e) => { if (isDirty()) { e.preventDefault(); e.returnValue = ''; } };
        window.addEventListener('beforeunload', h);
        return () => window.removeEventListener('beforeunload', h);
    });
    const menu = MENU.filter(m => m.owner ? isOwner : (m.id === 'dashboard' || m.id === 'settings' || can(`${m.id}.view`)));
    const pageOk = page === 'dashboard' || page === 'settings' || page === 'profile' || (page === 'staff' ? isOwner : can(`${page}.view`));
    useEffect(() => { if (me && !pageOk) setPage('dashboard'); }, [me, pageOk]);
    const counts = { students: students.length, teachers: teachers.length, courses: courses.length, groups: groups.length };

    const hitGroups = !q ? [] : [
        { id: 'students', label: "O'quvchilar", icon: GraduationCap, color: PALETTE[0], items: fStudents.slice(0, 3).map(x => ({ key: x.id, title: x.name, sub: x.username })) },
        { id: 'teachers', label: "O'qituvchilar", icon: Users, color: PALETTE[1], items: fTeachers.slice(0, 3).map(x => ({ key: x.id, title: x.name, sub: x.username })) },
        { id: 'courses', label: 'Kurslar', icon: BookOpen, color: PALETTE[3], items: fCourses.slice(0, 3).map(x => ({ key: x.id, title: x.name, sub: `${money(x.price)} so'm` })) },
        { id: 'groups', label: 'Guruhlar', icon: Layers, color: PALETTE[2], items: fGroups.slice(0, 3).map(x => ({ key: x.id, title: x.name, sub: x.course?.name || '' })) },
    ].filter(g => g.items.length && can(`${g.id}.view`));
    const globalSearch = page === 'dashboard' || page === 'settings' || page === 'profile';
    const onSearchKey = (e) => {
        if (e.key === 'Enter' && globalSearch && hitGroups.length) go(hitGroups[0].id, query.trim());
        if (e.key === 'Escape') { setQuery(''); setSearchOpen(false); e.currentTarget.blur(); }
    };

    const STAT_CODE = { students: 'STU-01', teachers: 'TCH-01', groups: 'GRP-01', courses: 'CRS-01' };
    const StatCard = ({ icon: Icon, tint, label, value, series, color, to }) => (
        <div className="card stat clickable" role="button" tabIndex={0} onClick={() => go(to)} onKeyDown={e => e.key === 'Enter' && go(to)}>
            <div className="stat-top">
                <div className="stat-icon" style={{ background: tint, color }}><Icon size={22} /></div>
                <div>
                    <div className="stat-value">{value}</div>
                    <div className="stat-label">{label}</div>
                </div>
                <span className="stat-code">{STAT_CODE[to]}</span>
            </div>
            <Sparkline values={series} color={color} />
        </div>
    );

    const Empty = ({ text }) => <div className="empty">{text}</div>;
    const code = (pre, id) => `${pre}-${String(id).padStart(4, '0')}`;

    const PageHead = ({ title, sub, action }) => (
        <div className="page-head">
            <div><h1>{title}</h1><p>{sub}</p></div>
            {action}
        </div>
    );

    const renderDashboard = () => (
        <>
            <PageHead title={`Xush kelibsiz, ${adminName}!`} sub="O'quv markazingizda bugun nima bo'layotgani." action={<div className="date-pill"><CalendarDays size={14} /> {today}</div>} />
            <div className="grid-4">
                {can('students.view') && <StatCard to="students" icon={GraduationCap} tint="rgba(56,189,248,0.14)" color={PALETTE[0]} label="O'quvchilar" value={students.length} series={stats.studentSpark} />}
                {can('teachers.view') && <StatCard to="teachers" icon={Users} tint="rgba(129,140,248,0.14)" color={PALETTE[1]} label="O'qituvchilar" value={teachers.length} series={stats.teacherSpark} />}
                {can('groups.view') && <StatCard to="groups" icon={Layers} tint="rgba(52,211,153,0.14)" color={PALETTE[2]} label="Guruhlar" value={groups.length} series={stats.groupSpark} />}
                {can('courses.view') && <StatCard to="courses" icon={Wallet} tint="rgba(251,191,36,0.14)" color={PALETTE[3]} label="O'rtacha kurs narxi" value={`${money(stats.avgPrice)} so'm`} series={stats.courseSpark} />}
            </div>

            <div className="grid-main" style={!(can('students.edit') || can('teachers.edit') || can('courses.edit') || can('groups.edit')) ? { gridTemplateColumns: '1fr' } : undefined}>
                {(can('students.view') || can('teachers.view')) ? <div className="card">
                    <div className="card-head">
                        <div>
                            <h3>Oxirgi {range === 12 ? '12 oy' : `${range} oy`}da qo'shilganlar</h3>
                            <small className="mono-sub">{stats.range}</small>
                        </div>
                        <div className="tabs">
                            {[[3, '3 oy'], [6, '6 oy'], [12, '1 yil']].map(([v, l]) => (
                                <button key={v} className={range === v ? 'on' : ''} onClick={() => setRange(v)}>{l}</button>
                            ))}
                        </div>
                    </div>
                    <div className="legend"><span><i style={{ background: PALETTE[0] }} />O'quvchilar</span><span><i style={{ background: PALETTE[1] }} />O'qituvchilar</span></div>
                    <LineChart labels={stats.labels} series={[
                        { name: "O'quvchilar", color: PALETTE[0], values: stats.studentSeries },
                        { name: "O'qituvchilar", color: PALETTE[1], values: stats.teacherSeries },
                    ]} />
                </div> : <div />}

                {(can('students.edit') || can('teachers.edit') || can('courses.edit') || can('groups.edit')) ? <div className="card">
                    <div className="card-head"><h3>Tezkor amallar</h3><span className="tag">CMD</span></div>
                    <div className="quick">
                        {can('students.edit') && <button onClick={() => { setEditId(null); setNewUser({ name: '', username: '', password: '', role: 'student' }); setModal('student'); }}><span style={{ background: 'rgba(56,189,248,0.14)', color: PALETTE[0] }}><GraduationCap size={22} /></span>O'quvchi qo'shish</button>}
                        {can('teachers.edit') && <button onClick={() => { setEditId(null); setNewUser({ name: '', username: '', password: '', role: 'teacher' }); setModal('teacher'); }}><span style={{ background: 'rgba(129,140,248,0.14)', color: PALETTE[1] }}><Users size={22} /></span>O'qituvchi qo'shish</button>}
                        {can('courses.edit') && <button onClick={() => { setEditId(null); setNewCourse({ name: '', price: '', description: '' }); setModal('course'); }}><span style={{ background: 'rgba(251,191,36,0.14)', color: PALETTE[3] }}><BookOpen size={22} /></span>Kurs qo'shish</button>}
                        {can('groups.edit') && <button onClick={() => { setEditId(null); setNewGroup({ name: '', course_id: '', teacher_id: '', days: '', start_time: '' }); setModal('group'); }}><span style={{ background: 'rgba(52,211,153,0.14)', color: PALETTE[2] }}><Layers size={22} /></span>Guruh ochish</button>}
                    </div>
                </div> : <div />}

            </div>

            {(prefs.showSchedule || prefs.showMonitor) && <div className={`grid-2 ${prefs.showSchedule && prefs.showMonitor ? '' : 'one'}`}>
                {prefs.showSchedule && <div className="card">
                    <div className="card-head"><div><h3>Bugungi jadval</h3></div><span className="count-chip">{todayLessons.length} ta dars</span></div>
                    {todayLessons.length ? (
                        <ul className="sched">
                            {todayLessons.map(l => (
                                <li key={l.id} className="clickable" onClick={() => go('groups', l.name)}>
                                    <time>{l.time}</time>
                                    <div><b>{l.name}</b><span>{l.sub}</span></div>
                                    <em className={`st ${l.status}`}>{STATUS_TXT[l.status]}</em>
                                </li>
                            ))}
                        </ul>
                    ) : <Empty text="Bugun darslar yo'q" />}
                </div>}

                {prefs.showMonitor && <div className="card">
                    <div className="card-head"><h3>Tizim holati</h3><button className="link" onClick={() => go('settings')}>Sozlamalar →</button></div>
                    <div className="mon">
                        <div><Server size={18} /><span>Server</span><b className={loadError ? 'bad' : 'good'}>{loadError ? 'Ulanmagan' : 'Ulangan'}</b></div>
                        <div><Activity size={18} /><span>API javob vaqti</span><b>{apiMs !== null ? `${apiMs} ms` : '—'}</b></div>
                        <div><Database size={18} /><span>Jami yozuvlar</span><b>{students.length + teachers.length + courses.length + groups.length}</b></div>
                        <div><RefreshCw size={18} /><span>Oxirgi yangilanish</span><b>{lastSync ? lastSync.toTimeString().slice(0, 5) : '—'}</b></div>
                    </div>
                </div>}
            </div>}

            {prefs.showActivity && <div className="grid-1">
                <div className="card">
                    <div className="card-head"><h3>So'nggi faollik</h3><span className="tag">LOG</span></div>
                    {stats.activity.filter(a => can(`${a.to}.view`)).length ? (
                        <ul className="activity">
                            {stats.activity.filter(a => can(`${a.to}.view`)).map((a, i) => (
                                <li key={i} className="clickable" onClick={() => go(a.to, a.sub)}><i style={{ background: a.color }} />
                                    <div><b>{a.title}</b><span>{a.sub}</span></div>
                                    <time>{timeAgo(a.t)}</time>
                                </li>
                            ))}
                        </ul>
                    ) : <Empty text="Hozircha faollik yo'q" />}
                </div>
            </div>}

            {prefs.showCharts && groups.length > 0 && <div className="grid-3">
                <div className="card">
                    <div className="card-head"><h3>Kurslar bo'yicha guruhlar</h3></div>
                    {stats.byCourse.length ? (
                        <div className="donut-row">
                            <Donut items={stats.byCourse} total={groups.length} centerLabel="Guruh" />
                            <ul className="donut-legend">
                                {stats.byCourse.map((c, i) => (
                                    <li key={c.label} className="clickable" onClick={() => go('groups', c.label)}><i style={{ background: PALETTE[i % PALETTE.length] }} />{c.label}<b>{c.value}</b></li>
                                ))}
                            </ul>
                        </div>
                    ) : <Empty text="Guruh ochilgach, bu yerda ko'rinadi" />}
                </div>

                {can('teachers.view') && <div className="card">
                    <div className="card-head"><h3>Band o'qituvchilar</h3><button className="link" onClick={() => go('teachers')}>Hammasi →</button></div>
                    {stats.teacherLoad.length ? (
                        <ul className="rank">
                            {stats.teacherLoad.map((t, i) => (
                                <li key={t.id} className="clickable" onClick={() => go('teachers', t.name)}><span className="rank-no">{i + 1}</span><span className="avatar">{initials(t.name)}</span>
                                    <div><b>{t.name}</b><span>{t.username}</span></div>
                                    <em>{t.count} guruh</em>
                                </li>
                            ))}
                        </ul>
                    ) : <Empty text="O'qituvchi qo'shilmagan" />}
                </div>}
            </div>}
        </>
    );

    const renderPage = () => {
        if (page === 'dashboard') return renderDashboard();
        if (page === 'students') {
            const DAY = 86400000, nowT = Date.now(), nd = new Date(nowT);
            const age = (u) => u.created_at ? nowT - new Date(u.created_at).getTime() : Infinity;
            const thisMonth = (u) => { if (!u.created_at) return false; const d = new Date(u.created_at); return d.getMonth() === nd.getMonth() && d.getFullYear() === nd.getFullYear(); };
            const week = students.filter(u => age(u) <= 7 * DAY).length;
            const month = students.filter(thisMonth).length;
            const FILTERS = [['all', 'Barchasi', students.length], ['week', 'Oxirgi 7 kun', week], ['month', 'Shu oy', month]];
            const list = fStudents.filter(u => stuFilter === 'all' || (stuFilter === 'week' ? age(u) <= 7 * DAY : thisMonth(u)));
            const exportCsv = () => {
                const esc = (v) => `"${String(v ?? '').replace(/"/g, '""')}"`;
                const rows = [['ID', 'Ism', 'Login', "Qo'shilgan"], ...list.map(u => [`STU-${String(u.id).padStart(4, '0')}`, u.name, u.username, u.created_at || ''])];
                const blob = new Blob(['\ufeff' + rows.map(r => r.map(esc).join(',')).join('\n')], { type: 'text/csv;charset=utf-8' });
                const a = document.createElement('a');
                a.href = URL.createObjectURL(blob); a.download = 'oquvchilar.csv'; a.click();
                setTimeout(() => URL.revokeObjectURL(a.href), 1000);
            };
            return (<>
                <PageHead title="O'quvchilar" sub={`Jami ${students.length} ta o'quvchi · ro'yxat va profillar nazorati`} action={<div className="head-actions">
                    <button className="btn ghost icon-only" title="CSV yuklab olish" aria-label="CSV yuklab olish" onClick={exportCsv} disabled={!list.length}><Download size={17} /></button>
                    {can('students.edit') && <button className="btn ghost" title="CSV fayldan import" onClick={() => notify("Import tez orada qo'shiladi")}><Upload size={16} /> Import</button>}
                    {can('students.edit') && <button className="btn primary" onClick={() => { setNewUser({ ...newUser, role: 'student' }); setModal('student'); }}><Plus size={17} /> O'quvchi qo'shish</button>}</div>} />
                <div className="mini-stats">
                    <div className="card"><span className="ms-ico"><GraduationCap size={20} /></span><div><b>{students.length}</b><span>Jami o'quvchilar</span></div></div>
                    <div className="card"><span className="ms-ico g"><CheckCircle2 size={20} /></span><div><b>{month}</b><span>Shu oy qo'shilgan</span></div></div>
                    <div className="card"><span className="ms-ico v"><Clock size={20} /></span><div><b>{week}</b><span>Oxirgi 7 kunda</span></div></div>
                </div>
                <div className="card">
                    <div className="filter-bar">
                        <div className="seg">{FILTERS.map(([id, l, n]) => <button key={id} className={stuFilter === id ? 'on' : ''} onClick={() => setStuFilter(id)}>{l} <em>{n}</em></button>)}</div>
                        <div className="search mini"><Search size={15} /><input placeholder="Ism yoki login..." value={query} onChange={e => setQuery(e.target.value)} /></div>
                    </div>
                    <div className="table-wrap"><table>
                        <thead><tr><th>Ism</th><th>Login</th><th>Guruhlar</th><th>Qo'shilgan</th><th className="right">Amallar</th></tr></thead>
                        <tbody>{list.length ? list.map(u => (
                            <tr key={u.id} className="clickrow" onClick={() => setPDrawer({ role: 'student', id: u.id, tab: 'info' })}>
                                <td><div className="person"><span className="avatar">{initials(u.name)}</span><div className="pn"><b>{u.name}</b><small>ID: STU-{String(u.id).padStart(4, '0')}</small></div></div></td>
                                <td className="muted">@{u.username}</td>
                                <td>{(() => { const mine = groups.filter(g => (g.students || []).some(x => x.id === u.id)); return mine.length ? <span className="tchips">{mine.slice(0, 2).map(g => <i key={g.id}>{g.name}</i>)}{mine.length > 2 && <i className="more">+{mine.length - 2}</i>}</span> : <span className="muted">Guruhsiz</span>; })()}</td>
                                <td className="muted">{u.created_at ? timeAgo(u.created_at) : '-'}</td>
                                <td className="right" onClick={e => e.stopPropagation()}>{can('students.edit') && <>
                                    <button className="icon-btn" title="Tahrirlash" onClick={() => openEditUser(u, 'student')}><Pencil size={15} /></button>
                                    <button className="icon-btn danger" title="O'chirish" onClick={() => deleteUser(u.id, 'student', u.name)}><Trash2 size={15} /></button></>}</td>
                            </tr>
                        )) : <tr><td colSpan="5"><Empty text={q || stuFilter !== 'all' ? 'Hech narsa topilmadi' : "Hozircha o'quvchilar yo'q"} /></td></tr>}</tbody>
                    </table></div>
                </div></>);
        }
        const download = (name, rows) => {
            const esc = (v) => `"${String(v ?? '').replace(/"/g, '""')}"`;
            const blob = new Blob(['﻿' + rows.map(r => r.map(esc).join(',')).join('\n')], { type: 'text/csv;charset=utf-8' });
            const el = document.createElement('a');
            el.href = URL.createObjectURL(blob); el.download = name; el.click();
            setTimeout(() => URL.revokeObjectURL(el.href), 1000);
        };
        const miniStats = (items) => (
            <div className="mini-stats">{items.map(([Ic, cls, val, label], i) => (
                <div className="card" key={i}><span className={`ms-ico ${cls}`}><Ic size={20} /></span><div><b>{val}</b><span>{label}</span></div><span className="tag">{`${page.slice(0, 3).toUpperCase()}-0${i + 1}`}</span></div>
            ))}</div>
        );
        const filterBar = (filters, cur, setCur, ph) => (
            <div className="filter-bar">
                <div className="seg">{filters.map(([id, l, n]) => <button key={id} className={cur === id ? 'on' : ''} onClick={() => setCur(id)}>{l} <em>{n}</em></button>)}</div>
                <div className="search mini"><Search size={15} /><input placeholder={ph} value={query} onChange={e => setQuery(e.target.value)} /></div>
            </div>
        );
        const headBtns = (onExport, disabled, addLabel, onAdd) => (
            <div className="head-actions">
                <button className="btn ghost icon-only" title="CSV yuklab olish" aria-label="CSV yuklab olish" onClick={onExport} disabled={disabled}><Download size={17} /></button>
                {can(`${page}.edit`) && <button className="btn ghost" title="CSV fayldan import" onClick={() => notify("Import tez orada qo'shiladi")}><Upload size={16} /> Import</button>}
                {can(`${page}.edit`) && <button className="btn primary" onClick={onAdd}><Plus size={17} /> {addLabel}</button>}
            </div>
        );

        if (page === 'teachers') {
            const withCount = teachers.map(t => ({ ...t, n: groups.filter(g => g.teacher_id === t.id).length }));
            const busyN = withCount.filter(t => t.n > 0).length;
            const list = withCount.filter(t => match(t.name, t.username) && (tFilter === 'all' || (tFilter === 'busy' ? t.n > 0 : t.n === 0)));
            return (<>
                <PageHead title="O'qituvchilar" sub={`Jami ${teachers.length} ta o'qituvchi · guruh yuklamasi va faoliyat nazorati`}
                    action={headBtns(() => download('oqituvchilar.csv', [['ID', 'Ism', 'Login', 'Guruhlar', "Qo'shilgan"], ...list.map(t => [code('TCH', t.id), t.name, t.username, t.n, t.created_at || ''])]), !list.length, "O'qituvchi qo'shish", () => { setNewUser({ ...newUser, role: 'teacher' }); setModal('teacher'); })} />
                {miniStats([[Users, '', teachers.length, "Jami o'qituvchilar"], [CheckCircle2, 'g', busyN, 'Guruhi bor ustozlar'], [Layers, 'v', groups.length, 'Jami guruhlar']])}
                <div className="card">
                    {filterBar([['all', 'Barchasi', teachers.length], ['busy', 'Guruhi bor', busyN], ['free', "Bo'sh", teachers.length - busyN]], tFilter, setTFilter, 'Ism yoki login...')}
                    <div className="table-wrap"><table>
                        <thead><tr><th>Ism</th><th>Login</th><th>Guruhlar</th><th>Qo'shilgan</th><th className="right">Amallar</th></tr></thead>
                        <tbody>{list.length ? list.map(u => (
                            <tr key={u.id} className="clickrow" onClick={() => setPDrawer({ role: 'teacher', id: u.id, tab: 'info' })}>
                                <td><div className="person"><span className="avatar">{initials(u.name)}</span><div className="pn"><b>{u.name}</b><small>ID: {code('TCH', u.id)}</small></div></div></td>
                                <td className="muted">@{u.username}</td>
                                <td>{u.n ? <button className="linkish" onClick={e => { e.stopPropagation(); go('groups', u.name); }}>{u.n} ta guruh →</button> : <span className="muted">0 ta</span>}</td>
                                <td className="muted">{u.created_at ? timeAgo(u.created_at) : '-'}</td>
                                <td className="right" onClick={e => e.stopPropagation()}>{can('teachers.edit') && <>
                                    <button className="icon-btn" title="Tahrirlash" onClick={() => openEditUser(u, 'teacher')}><Pencil size={15} /></button>
                                    <button className="icon-btn danger" title="O'chirish" onClick={() => deleteUser(u.id, 'teacher', u.name)}><Trash2 size={15} /></button></>}</td>
                            </tr>
                        )) : <tr><td colSpan="5"><Empty text={q || tFilter !== 'all' ? 'Hech narsa topilmadi' : "Hozircha o'qituvchilar yo'q"} /></td></tr>}</tbody>
                    </table></div>
                </div></>);
        }

        if (page === 'courses') {
            const rows = courses.map(c => {
                const gs = groups.filter(g => g.course_id === c.id);
                return { ...c, n: gs.length, tNames: [...new Set(gs.map(g => g.teacher?.name).filter(Boolean))] };
            });
            const weekAgo = Date.now() - 7 * 864e5;
            const isNew = (c) => c.created_at && new Date(c.created_at).getTime() >= weekAgo;
            const popular = rows.filter(c => c.n >= 3).length;
            const empty = rows.filter(c => c.n === 0).length;
            const fresh = rows.filter(isNew).length;
            const withG = rows.filter(c => c.n > 0).length;
            const passF = (c) => cFilter === 'all' || (cFilter === 'pop' ? c.n >= 3 : cFilter === 'none' ? c.n === 0 : isNew(c));
            const sorters = { name: (a, b) => a.name.localeCompare(b.name), priceUp: (a, b) => a.price - b.price, priceDown: (a, b) => b.price - a.price, groups: (a, b) => b.n - a.n, newest: (a, b) => b.id - a.id };
            const list = rows.filter(c => match(c.name) && passF(c)).sort(sorters[cSort]);
            return (<>
                <PageHead title="Kurslar" sub={`Jami ${courses.length} ta kurs · oylik narxlar va guruhlar taqsimoti`}
                    action={headBtns(() => download('kurslar.csv', [['ID', 'Kurs', "Narxi (so'm)", 'Guruhlar', "O'qituvchilar"], ...list.map(c => [code('CRS', c.id), c.name, c.price, c.n, c.tNames.join('; ')])]), !list.length, "Kurs qo'shish", () => setModal('course'))} />
                {miniStats([[BookOpen, '', courses.length, 'Jami kurslar'], [CheckCircle2, 'g', withG, 'Guruhi bor kurslar'], [Wallet, 'y', `${money(stats.avgPrice)} so'm`, "O'rtacha oylik narx"]])}
                <div className="card">
                    <div className="filter-bar">
                        <div className="seg">{[['all', 'Barchasi', courses.length], ['pop', 'Ommabop (3+ guruh)', popular], ['none', 'Guruhsiz', empty], ['new', 'Yangi (7 kun)', fresh]].map(([id, l, n]) => <button key={id} className={cFilter === id ? 'on' : ''} onClick={() => setCFilter(id)}>{l} <em>{n}</em></button>)}</div>
                        <select className="sort-sel" value={cSort} onChange={e => setCSort(e.target.value)}>
                            <option value="name">Nomi (A-Z)</option><option value="priceUp">Narxi: arzonidan</option><option value="priceDown">Narxi: qimmatidan</option><option value="groups">Guruhlar soni</option><option value="newest">Eng yangi</option>
                        </select>
                        <div className="search mini"><Search size={15} /><input placeholder="Kurs nomi..." value={query} onChange={e => setQuery(e.target.value)} /></div>
                    </div>
                    <div className="table-wrap"><table>
                        <thead><tr><th>Kurs</th><th>Narxi (oyiga)</th><th>Guruhlar</th><th>O'qituvchilar</th><th>Qo'shilgan</th><th className="right">Amallar</th></tr></thead>
                        <tbody>{list.length ? list.map(c => (
                            <tr key={c.id} className="clickrow" onClick={() => { setDrawer(c.id); setDrawerTab('info'); }}>
                                <td><div className="person"><span className="avatar sq"><BookOpen size={16} /></span><div className="pn"><b>{c.name}</b><small>ID: {code('CRS', c.id)}</small></div></div></td>
                                <td><b>{money(c.price)} so'm</b></td>
                                <td>{c.n ? <span>{c.n} ta guruh</span> : <span className="muted">0 ta</span>}</td>
                                <td>{c.tNames.length ? <span className="tchips">{c.tNames.slice(0, 2).map(n => <i key={n}>{n.split(' ').slice(0, 2).join(' ')}</i>)}{c.tNames.length > 2 && <i className="more">+{c.tNames.length - 2}</i>}</span> : <span className="muted">Tayinlanmagan</span>}</td>
                                <td className="muted">{c.created_at ? timeAgo(c.created_at) : '-'}</td>
                                <td className="right" onClick={e => e.stopPropagation()}>{can('courses.edit') && <>
                                    <button className="icon-btn" title="Tahrirlash" onClick={() => openEditCourse(c)}><Pencil size={15} /></button>
                                    <button className="icon-btn danger" title="O'chirish" onClick={() => deleteCourse(c)}><Trash2 size={15} /></button></>}</td>
                            </tr>
                        )) : <tr><td colSpan="6"><Empty text={q || cFilter !== 'all' ? 'Hech narsa topilmadi' : "Hozircha kurslar yo'q"} /></td></tr>}</tbody>
                    </table></div>
                </div></>);
        }

        if (page === 'groups') {
            const dow = new Date().getDay();
            const isToday = (g) => parseDays(g.days).includes(dow);
            const todayN = groups.filter(isToday).length;
            const toqN = groups.filter(g => String(g.days).toLowerCase().includes('toq')).length;
            const juftN = groups.filter(g => String(g.days).toLowerCase().includes('juft')).length;
            const list = groups.filter(g => match(g.name, g.course?.name, g.teacher?.name, g.days) && (gFilter === 'all' || (gFilter === 'today' ? isToday(g) : String(g.days).toLowerCase().includes(gFilter))));
            return (<>
                <PageHead title="Guruhlar" sub={`Jami ${groups.length} ta guruh · dars jadvali va o'qituvchilar nazorati`}
                    action={headBtns(() => download('guruhlar.csv', [['ID', 'Guruh', 'Kurs', "O'qituvchi", 'Kunlar', 'Vaqt'], ...list.map(g => [code('GRP', g.id), g.name, g.course?.name, g.teacher?.name, g.days, String(g.start_time).slice(0, 5)])]), !list.length, 'Guruh ochish', () => setModal('group'))} />
                {miniStats([[Layers, '', groups.length, 'Jami guruhlar'], [CalendarDays, 'g', todayN, 'Bugun darsi bor'], [BookOpen, 'y', new Set(groups.map(g => g.course_id)).size, 'Qamrab olingan kurslar']])}
                <div className="card">
                    {filterBar([['all', 'Barchasi', groups.length], ['today', 'Bugun', todayN], ['toq', 'Toq', toqN], ['juft', 'Juft', juftN]], gFilter, setGFilter, "Guruh, kurs yoki ustoz...")}
                    <div className="table-wrap"><table>
                        <thead><tr><th>Guruh</th><th>Kurs</th><th>O'qituvchi</th><th>Vaqt</th><th>O'quvchilar</th><th className="right">Amallar</th></tr></thead>
                        <tbody>{list.length ? list.map(g => (
                            <tr key={g.id} className="clickrow" onClick={() => openGroupDrawer(g)}>
                                <td><div className="person"><span className="avatar sq">{String(g.name).slice(0, 2).toUpperCase()}</span><div className="pn"><b>{g.name}</b><small>ID: {code('GRP', g.id)}</small></div></div></td>
                                <td>{g.course?.name ? <button className="linkish" onClick={e => { e.stopPropagation(); go('courses', g.course.name); }}>{g.course.name}</button> : '-'}</td>
                                <td>{g.teacher?.name ? <button className="linkish" onClick={e => { e.stopPropagation(); go('teachers', g.teacher.name); }}>{g.teacher.name}</button> : '-'}</td>
                                <td className="muted"><span className="chip"><Clock size={13} /> {g.days} · {String(g.start_time).slice(0, 5)}</span></td>
                                <td><span className="chip"><Users size={13} /> {g.students_count ?? (g.students || []).length} ta</span></td>
                                <td className="right" onClick={e => e.stopPropagation()}>{can('groups.edit') && <>
                                    <button className="icon-btn" title="Tahrirlash" onClick={() => openEditGroup(g)}><Pencil size={15} /></button>
                                    <button className="icon-btn danger" title="O'chirish" onClick={() => deleteGroup(g)}><Trash2 size={15} /></button></>}</td>
                            </tr>
                        )) : <tr><td colSpan="6"><Empty text={q || gFilter !== 'all' ? 'Hech narsa topilmadi' : "Hozircha guruhlar yo'q"} /></td></tr>}</tbody>
                    </table></div>
                </div></>);
        }
        if (page === 'staff') {
            const summ = (r) => PERM_SECTIONS.map(([k, l]) => { const p = r.permissions || []; return p.includes(`${k}.edit`) ? `${l}: to'liq` : p.includes(`${k}.view`) ? `${l}: ko'rish` : null; }).filter(Boolean);
            return (<>
                <PageHead title="Xodimlar va rollar" sub="Kim nimani ko'rishi va qila olishini shu yerda belgilaysiz"
                    action={<div className="head-actions">
                        <button className="btn ghost" onClick={() => { setEditId(null); setNewRole({ name: '', permissions: [] }); setModal('role'); }}><Plus size={16} /> Rol qo'shish</button>
                        <button className="btn primary" onClick={() => { setEditId(null); setNewStaff({ name: '', username: '', password: '', role_id: roles[0]?.id || '', permissions: roles[0]?.permissions || [] }); setModal('staff'); }}><Plus size={17} /> Xodim qo'shish</button></div>} />
                <div className="card">
                    <div className="card-head"><div><h3>Rollar</h3><small className="mono-sub">Har bir rolga qaysi bo'limlar ochiq ekanini belgilang</small></div></div>
                    <div className="table-wrap"><table>
                        <thead><tr><th>Rol</th><th>Ruxsatlar</th><th>Xodimlar</th><th className="right">Amallar</th></tr></thead>
                        <tbody>
                            <tr><td><b>Owner</b><div className="muted" style={{ fontSize: 12 }}>Tizim egasi</div></td><td><span className="tchips"><i>Hamma narsa</i><i>Xodimlar va rollar</i><i>Kompaniya sozlamalari</i></span></td><td className="muted">{staffList.filter(u => u.is_owner).length} ta</td><td className="right muted">O'zgartirib bo'lmaydi</td></tr>
                            <tr><td><b>O'qituvchi</b><div className="muted" style={{ fontSize: 12 }}>Avtomatik rol</div></td><td><span className="tchips"><i>O'z guruhlari</i><i>O'z o'quvchilari</i></span></td><td className="muted">{teachers.length} ta</td><td className="right muted">O'zgartirib bo'lmaydi</td></tr>
                            {roles.map(r => (
                                <tr key={r.id}>
                                    <td><b>{r.name}</b></td>
                                    <td>{summ(r).length ? <span className="tchips">{summ(r).map(t => <i key={t}>{t}</i>)}</span> : <span className="muted">Faqat Dashboard</span>}</td>
                                    <td className="muted">{r.users_count} ta</td>
                                    <td className="right">
                                        <button className="icon-btn" title="Tahrirlash" onClick={() => { setEditId(r.id); setNewRole({ name: r.name, permissions: r.permissions || [] }); setModal('role'); }}><Pencil size={15} /></button>
                                        <button className="icon-btn danger" title="O'chirish" onClick={() => deleteRole(r)}><Trash2 size={15} /></button>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table></div>
                </div>
                <div className="card" style={{ marginTop: 16 }}>
                    <div className="card-head"><div><h3>Xodimlar</h3><small className="mono-sub">Owner, xodimlar va o'qituvchilar bitta ro'yxatda</small></div></div>
                    <div className="table-wrap"><table>
                        <thead><tr><th>Ism</th><th>Login</th><th>Rol</th><th className="right">Amallar</th></tr></thead>
                        <tbody>{(staffList.length || teachers.length) ? [...staffList.map(u => ({ ...u, kind: u.is_owner ? 'owner' : 'staff' })), ...teachers.map(t => ({ ...t, kind: 'teacher' }))].map(u => (
                            <tr key={`${u.kind}-${u.id}`}>
                                <td><div className="person"><span className="avatar">{initials(u.name)}</span><div className="pn"><b>{u.name}</b>{u.invite_pending && <small className="indiv">Taklif kutilmoqda</small>}</div></div></td>
                                <td className="muted">@{u.username}</td>
                                <td>{u.kind === 'owner' ? <span className="dbadge">Owner</span> : (() => {
                                    const base = u.role?.permissions ?? (u.kind === 'teacher' ? TEACHER_DEFAULT : []);
                                    const indiv = u.permissions != null && !sameSet(u.permissions, base);
                                    const nm = u.role?.name || (u.kind === 'teacher' ? "O'qituvchi" : null);
                                    return <span>{nm ? (u.kind === 'teacher' ? <span className="dbadge" style={{ background: 'transparent' }}>{nm}</span> : nm) : <span className="muted">Rolsiz</span>}{indiv && <i className="indiv" title="Bu odamga rolnikidan farqli ruxsatlar berilgan"> · individual</i>}</span>;
                                })()}</td>
                                <td className="right">
                                    {u.kind === 'owner' && <span className="muted" title="Owner akkauntini o'zgartirib bo'lmaydi">—</span>}
                                    {(u.kind === 'staff' || u.kind === 'teacher') && (u.invite_pending || u.email) && <button className="icon-btn" title="Taklifni qayta yuborish" onClick={() => resendInvite(u.kind, u)}><Send size={15} /></button>}
                                    {u.kind === 'staff' && <>
                                        <button className="icon-btn" title="Tahrirlash" onClick={() => { setEditId(u.id); setNewStaff({ name: u.name, username: u.username, email: u.email || '', password: '', role_id: u.role_id || '', permissions: effPerms(u) }); setModal('staff'); }}><Pencil size={15} /></button>
                                        <button className="icon-btn danger" title="O'chirish" onClick={() => deleteStaff(u)}><Trash2 size={15} /></button></>}
                                    {u.kind === 'teacher' && <>
                                        <button className="icon-btn" title="Tahrirlash" onClick={() => openEditUser(u, 'teacher')}><Pencil size={15} /></button>
                                        <button className="icon-btn danger" title="O'chirish" onClick={() => deleteUser(u.id, 'teacher', u.name)}><Trash2 size={15} /></button></>}
                                </td>
                            </tr>
                        )) : <tr><td colSpan="4"><Empty text="Xodimlar yuklanmoqda..." /></td></tr>}</tbody>
                    </table></div>
                </div></>);
        }
        if (page === 'settings') {
            const Toggle = ({ k, title, hint }) => (
                <label className="opt"><div><b>{title}</b>{hint && <span>{hint}</span>}</div>
                    <input type="checkbox" className="sw" checked={!!prefs[k]} onChange={e => setPref(k, e.target.checked)} /></label>
            );
            const total = students.length + teachers.length + courses.length + groups.length;
            return (<>
                <PageHead title="Sozlamalar" sub="Dashboard va platforma sozlamalari" action={<button className="btn ghost" onClick={resetPrefs}><RefreshCw size={15} /> Asl holatga qaytarish</button>} />
                <div className="set-grid">
                    <div className="set-col">
                        <div className="card">
                            <div className="card-head"><div><h3><Layers size={17} /> Platforma</h3><small className="mono-sub">O'quv markazi ma'lumotlari</small></div><span className="tag">SYS-01</span></div>
                            <div className="form">
                                <label>Markaz nomi
                                    <input value={company.name} maxLength={60} onChange={e => setCo({ name: e.target.value || 'SmartEdu' })} />
                                </label>
                                <label>Dars davomiyligi (daqiqa)
                                    <select value={prefs.lessonMin} onChange={e => setPref('lessonMin', Number(e.target.value))}>
                                        {[45, 60, 90, 120].map(m => <option key={m} value={m}>{m} daqiqa</option>)}
                                    </select>
                                </label>
                                <button type="button" className="btn ghost wide" onClick={() => setCoOpen(true)}><Building2 size={15} /> Kompaniya ma'lumotlari</button>
                                <p className="hint">Dars davomiyligi "Bugungi jadval"da dars qachon TUGAGAN deb belgilanishini aniqlaydi.</p>
                            </div>
                        </div>
                        <div className="card">
                            <div className="card-head"><div><h3><Activity size={17} /> Ma'lumotlar</h3><small className="mono-sub">Yangilanish va ulanish</small></div><span className="tag">SYS-02</span></div>
                            <div className="form">
                                <label>Avtomatik yangilash
                                    <select value={prefs.autoRefresh} onChange={e => setPref('autoRefresh', Number(e.target.value))}>
                                        <option value={0}>O'chirilgan</option><option value={1}>Har 1 daqiqada</option><option value={5}>Har 5 daqiqada</option><option value={15}>Har 15 daqiqada</option>
                                    </select>
                                </label>
                            </div>
                            <dl className="kv">
                                <div><dt>Server</dt><dd className={loadError ? 'bad' : 'good'}>{loadError ? 'Ulanmagan' : `Ulangan${apiMs !== null ? ` · ${apiMs} ms` : ''}`}</dd></div>
                                <div><dt>Jami yozuvlar</dt><dd>{total}</dd></div>
                                <div><dt>Oxirgi yangilanish</dt><dd>{lastSync ? lastSync.toTimeString().slice(0, 8) : '—'}</dd></div>
                            </dl>
                            <button className="btn ghost wide" onClick={() => { setLoading(true); fetchData(); }}><RefreshCw size={15} /> Hozir yangilash</button>
                        </div>
                    </div>
                    <div className="set-col">
                        <div className="card">
                            <div className="card-head"><div><h3><SlidersHorizontal size={17} /> Dashboard bo'limlari</h3><small className="mono-sub">Nimalar ko'rinishini tanlang</small></div><span className="tag">SYS-03</span></div>
                            <div className="opts">
                                <Toggle k="showSchedule" title="Bugungi jadval" hint="Bugungi darslar ro'yxati" />
                                <Toggle k="showMonitor" title="Tizim holati" hint="Server, API tezligi, yozuvlar" />
                                <Toggle k="showActivity" title="So'nggi faollik" hint="Yangi qo'shilganlar lentasi" />
                                <Toggle k="showCharts" title="Guruhlar diagrammasi va band o'qituvchilar" />
                            </div>
                            <label className="opt-sel">Grafik davri (boshlang'ich)
                                <select value={prefs.range} onChange={e => { const v = Number(e.target.value); setPref('range', v); setRange(v); }}>
                                    <option value={3}>3 oy</option><option value={6}>6 oy</option><option value={12}>1 yil</option>
                                </select>
                            </label>
                        </div>
                        <div className="card">
                            <div className="card-head"><div><h3><Zap size={17} /> Effektlar</h3><small className="mono-sub">Animatsiyalar va fon</small></div><span className="tag">SYS-04</span></div>
                            <div className="opts">
                                <Toggle k="motion" title="Animatsiyalar" hint="Sahifa o'tishi, harakatlanuvchi sharlar" />
                                <Toggle k="hud" title="Kiber HUD fon" hint="Faqat Kiber mavzuda ko'rinadi" />
                            </div>
                        </div>
                    </div>
                </div></>);
        }

        const pv = pw.new_password;
        const score = (pv.length >= 6 ? 1 : 0) + (pv.length >= 10 ? 1 : 0) + (/[A-Z]/.test(pv) && /[a-z]/.test(pv) ? 1 : 0) + (/\d/.test(pv) && /[^A-Za-z0-9]/.test(pv) ? 1 : 0);
        const scoreTxt = !pv ? 'KUTILMOQDA' : ['JUDA ZAIF', 'ZAIF', "O'RTACHA", 'YAXSHI', 'KUCHLI'][score];
        const ua = navigator.userAgent;
        const browser = /Edg\//.test(ua) ? 'Edge' : /Chrome\//.test(ua) ? 'Chrome' : /Firefox\//.test(ua) ? 'Firefox' : /Safari\//.test(ua) ? 'Safari' : 'Brauzer';
        const os = /Windows/.test(ua) ? 'Windows' : /Android/.test(ua) ? 'Android' : /iPhone|iPad/.test(ua) ? 'iOS' : /Mac/.test(ua) ? 'macOS' : /Linux/.test(ua) ? 'Linux' : '';
        const pwType = showPw ? 'text' : 'password';
        return (<>
            <PageHead title="Profil sozlamalari" sub="Hisob xavfsizligi va parol" />
            <div className="set-grid">
                <div className="card">
                    <div className="card-head"><div><h3><Lock size={17} /> Parolni o'zgartirish</h3><small className="mono-sub">Kirish kalitini muntazam yangilab turing</small></div></div>
                    <form onSubmit={changePassword} className="form">
                        <label>Eski parol<div className="pw-field"><input type={pwType} value={pw.old_password} onChange={e => setPw({ ...pw, old_password: e.target.value })} placeholder="Joriy parolni kiriting" required />
                            <button type="button" onClick={() => setShowPw(v => !v)} title="Ko'rsatish">{showPw ? <EyeOff size={16} /> : <Eye size={16} />}</button></div></label>
                        <div className="two">
                            <label>Yangi parol<input type={pwType} minLength={3} value={pw.new_password} onChange={e => setPw({ ...pw, new_password: e.target.value })} placeholder="Kamida 3 ta belgi" required /></label>
                            <label>Parolni tasdiqlash<input type={pwType} value={pwConfirm} onChange={e => setPwConfirm(e.target.value)} placeholder="Yangi parolni takrorlang" required /></label>
                        </div>
                        <div className="strength"><span>PAROL KUCHI</span><b>{scoreTxt}</b></div>
                        <div className="meter">{[0, 1, 2, 3].map(i => <i key={i} className={i < score ? `on s${score}` : ''} />)}</div>
                        {pwConfirm && pv !== pwConfirm && <p className="hint bad">Parollar mos kelmayapti</p>}
                        <button className="btn primary" disabled={busy}>Parolni saqlash</button>
                        <p className="hint">Saqlangandan so'ng tizimdan chiqarilasiz va yangi parol bilan qayta kirasiz.</p>
                    </form>
                </div>

                <div className="set-col">
                    <div className="card">
                        <div className="card-head"><div><h3><User size={17} /> Profil</h3><small className="mono-sub">Hisob ma'lumotlari</small></div></div>
                        <dl className="kv">
                            <div><dt>Ism</dt><dd>{adminName}</dd></div>
                            <div><dt>Rol</dt><dd>{roleLabel}</dd></div>
                            <div><dt>Markaz</dt><dd>{company.name}{company.tagline ? ` · ${company.tagline}` : ''}</dd></div>
                        </dl>
                    </div>

                    <div className="card">
                        <div className="card-head"><div><h3><Monitor size={17} /> Joriy seans</h3><small className="mono-sub">Siz hozir ulangan qurilma</small></div><span className="count-chip">Faol</span></div>
                        <dl className="kv">
                            <div><dt>Qurilma</dt><dd>{browser}{os ? ` — ${os}` : ''}</dd></div>
                            <div><dt>Server</dt><dd className={loadError ? 'bad' : 'good'}>{loadError ? 'Ulanmagan' : `Ulangan${apiMs !== null ? ` · ${apiMs} ms` : ''}`}</dd></div>
                        </dl>
                        <button className="btn ghost wide" onClick={logout}><LogOut size={15} /> Tizimdan chiqish</button>
                    </div>
                </div>
            </div></>);
    };

    const renderCompany = () => {
        const FIELDS = [['phone', 'Telefon', Phone, '+998 90 123 45 67'], ['email', 'Elektron pochta', Mail, 'info@markaz.uz'], ['address', 'Manzil', MapPin, 'Toshkent, ...'], ['website', 'Veb-sayt', Globe, 'https://...'], ['hours', 'Ish vaqti', Clock3, 'Du–Sha, 09:00–20:00'], ['telegram', 'Telegram', Send, '@markaz']];
        const card = [company.name, company.tagline, ...FIELDS.filter(([k]) => company[k]).map(([k, l]) => `${l}: ${company[k]}`)].join('\n');
        const BRANDS = ['#4f46e5', '#2563eb', '#0891b2', '#059669', '#d97706', '#dc2626', '#db2777', '#7c3aed'];
        const pickLogo = async (e) => {
            const f = e.target.files?.[0];
            e.target.value = '';
            if (!f) return;
            try { setCo({ logo: await shrinkLogo(f) }); } catch { notify("Rasmni o'qib bo'lmadi", 'err'); }
        };
        const STATUS = { saving: 'Saqlanmoqda…', saved: 'Serverga saqlandi — hamma panelda ko\'rinadi', local: 'Serverga saqlanmadi (faqat shu brauzerda). Backend yangilanganmi?' };
        return (
            <div className="co-body">
                {!isOwner && <p className="hint" style={{ margin: 0 }}>Kompaniya ma'lumotlarini faqat Owner o'zgartira oladi.</p>}
                <fieldset disabled={!isOwner} style={{ display: 'contents', border: 0, margin: 0, padding: 0, minWidth: 0 }}>
                <div className="co-hero">
                    <label className="co-logo big up" title="Logotip yuklash">
                        {company.logo ? <img src={company.logo} alt="" /> : (company.name || 'S').slice(0, 1).toUpperCase()}
                        <input type="file" accept="image/*" hidden onChange={pickLogo} />
                    </label>
                    <div className="co-names">
                        <input value={company.name} maxLength={60} onChange={e => setCo({ name: e.target.value || 'SmartEdu' })} placeholder="Kompaniya nomi" />
                        <input value={company.tagline || ''} maxLength={80} onChange={e => setCo({ tagline: e.target.value })} placeholder="Shior yoki yo'nalish" />
                    </div>
                </div>
                {company.logo && <button className="linkish" style={{ justifySelf: 'start' }} onClick={() => setCo({ logo: null })}>Logotipni olib tashlash</button>}

                <div className="co-sec">
                    <b>Brend rangi</b>
                    <div className="brand-row">
                        {BRANDS.map(c => <button key={c} className={`swatch${company.brand_color === c ? ' on' : ''}`} style={{ background: c }} onClick={() => setCo({ brand_color: c })} title={c}>{company.brand_color === c && <Check size={15} />}</button>)}
                        <label className="swatch custom" title="O'zingiz tanlang"><input type="color" value={brandHex || '#4f46e5'} onChange={e => setCo({ brand_color: e.target.value })} /></label>
                        {company.brand_color && <button className="linkish" onClick={() => setCo({ brand_color: null })}>Tozalash</button>}
                    </div>
                </div>

                <div className="co-sec">
                    <b>Platforma mavzusi</b>
                    <div className="co-two">
                        <label>Yangi foydalanuvchilar uchun
                            <select value={pickTheme(company.default_theme)} onChange={e => setCo({ default_theme: e.target.value })}>
                                {allowedThemes.map(t => <option key={t.id} value={t.id}>{t.label}</option>)}
                            </select>
                        </label>
                        <label className="chk"><input type="checkbox" className="sw" checked={!!company.allow_special} onChange={e => setCo({ allow_special: e.target.checked })} /><span>Pro mavzularga ruxsat</span></label>
                    </div>
                </div>

                <div className="co-stats">
                    {[[GraduationCap, students.length, "O'quvchilar"], [Users, teachers.length, "O'qituvchilar"], [BookOpen, courses.length, 'Kurslar'], [Layers, groups.length, 'Guruhlar']].map(([Ic, n, l]) => (
                        <div key={l}><Ic size={16} /><b>{n}</b><span>{l}</span></div>
                    ))}
                </div>
                <div className="co-fields">
                    {FIELDS.map(([k, l, Ic, ph]) => (
                        <label key={k}><span><Ic size={13} /> {l}</span>
                            <input value={company[k] || ''} onChange={e => setCo({ [k]: e.target.value })} placeholder={ph} /></label>
                    ))}
                    <label><span><Send size={13} /> Instagram</span><input value={company.instagram || ''} onChange={e => setCo({ instagram: e.target.value })} placeholder="@markaz" /></label>
                </div>
                </fieldset>
                <p className={`hint${coStatus === 'local' ? ' bad' : ''}`}>{STATUS[coStatus] || "O'zgarishlar avtomatik saqlanadi."}</p>
                <div className="co-actions">
                    <button className="btn ghost" onClick={() => { try { navigator.clipboard.writeText(card); notify('Kontakt nusxalandi'); } catch { notify('Nusxalab bo\'lmadi', 'err'); } }}><Copy size={15} /> Kontaktni nusxalash</button>
                    <button className="btn primary" onClick={() => setCoOpen(false)}>Tayyor</button>
                </div>
            </div>
        );
    };

    const renderThemes = () => (
            <div className="th-body">
                {[['work', 'Oddiy mavzular', "Faqat ranglar o'zgaradi — harakat va shrift o'zgarmaydi"], ['fun', 'Pro mavzular', "Rang, harakat va shrift — butunlay boshqacha uslub"]].map(([g, title, sub]) => {
                    const list = allowedThemes.filter(t => t.group === g);
                    if (!list.length) return null;
                    return (
                        <div key={g} className="tgroup">
                            <div className="tgroup-head"><b>{title}</b><span>{sub}</span>{g === 'fun' && <em className="fun-badge">Pro</em>}</div>
                            <div className="tgal">
                                {list.map(t => (
                        <button key={t.id} className={`tcard${themeId === t.id ? ' on' : ''}`} onClick={(e) => applyTheme(t.id, e)}
                            onMouseEnter={() => { try { if (window.matchMedia('(hover: hover)').matches && t.id !== 'auto') setPreview(t.id); } catch { /* ignore */ } }}
                            onMouseLeave={() => setPreview(null)}>
                            <div className={`tp th-${t.id}`} style={t.id === 'custom' ? customVars(prefs.customBg, prefs.customAccent) : undefined}>
                                {t.id === 'auto' ? <span className="au-dot"><Monitor size={22} /></span> : <>
                                    <div className="s"><u /><u /><u /><u /></div>
                                    <div className="m">
                                        <div className="r"><i /><i /><i /></div>
                                        <div className="c"><svg viewBox="0 0 100 40" preserveAspectRatio="none"><path d="M0,30 C15,28 20,12 35,16 S60,30 72,14 S92,8 100,6" fill="none" stroke="var(--t-accent)" strokeWidth="2.4" /><path d="M0,30 C15,28 20,12 35,16 S60,30 72,14 S92,8 100,6 V40 H0Z" fill="var(--t-accent)" opacity=".14" /></svg></div>
                                    </div>
                                </>}
                            </div>
                            <div className="tmeta"><b><t.icon size={14} />{t.label}</b><span>{t.tag}</span>{themeId === t.id && <i className="tick"><Check size={13} /></i>}</div>
                        </button>
                    ))}
                            </div>
                            {g === 'work' && themeId === 'custom' && (
                                <div className="rgb-row">
                                    <label>Fon rangi<input type="color" value={prefs.customBg} onChange={e => setPref('customBg', e.target.value)} /><code>{prefs.customBg}</code></label>
                                    <label>Aksent rangi<input type="color" value={prefs.customAccent} onChange={e => setPref('customAccent', e.target.value)} /><code>{prefs.customAccent}</code></label>
                                    <span>Matn va kartalar rangi fonga qarab o'zi moslashadi.</span>
                                </div>
                            )}
                        </div>
                    );
                })}
                <p className="app-note">Kursorni kartaga olib borsangiz, mavzu vaqtincha ko'rinadi. Bossangiz saqlanadi. Klaviaturada <kbd>T</kbd> mavzuni almashtiradi.</p>
                <div className="app-sec">
                    <b>Aksent rangi {brandHex && prefs.accent === 'theme' ? '(kompaniya rangi)' : ''}</b>
                    <div className="accent-row">
                        {ACCENTS.map(a => (
                            <button key={a.id} className={`swatch${a.id === 'theme' ? ' theme' : ''}${prefs.accent === a.id ? ' on' : ''}`} title={a.label} disabled={active === 'cyber'}
                                style={a.hex ? { background: a.hex } : undefined} onClick={() => setPref('accent', a.id)}>{prefs.accent === a.id && a.hex && <Check size={15} />}</button>
                        ))}
                        {active === 'cyber' && <span className="app-note" style={{ margin: 0 }}>Kiber mavzu o'z rangida qoladi.</span>}
                    </div>
                </div>
                <div className="app-sec">
                    <b>Zichlik</b>
                    <div className="seg" style={{ width: 'fit-content' }}>
                        <button className={prefs.density !== 'compact' ? 'on' : ''} onClick={() => setPref('density', 'comfortable')}>Keng</button>
                        <button className={prefs.density === 'compact' ? 'on' : ''} onClick={() => setPref('density', 'compact')}>Ixcham</button>
                    </div>
                </div>
                        </div>
    );

    const isUserModal = modal === 'student' || modal === 'teacher';

    return (
        <div className={`shell neo th-${active}${active === 'cyber' ? ' cyber' : ''}${prefs.motion ? '' : ' calm'}${prefs.density === 'compact' ? ' compact' : ''}`} style={{ position: 'relative', overflow: 'hidden', ...(active === 'custom' ? customVars(prefs.customBg, prefs.customAccent) : {}), ...(accentOn ? { '--t-accent': accentPick.hex, '--t-ink': accentPick.ink } : {}) }}>
            <style>{THEME_CSS}</style>
            <style>{CSS}</style>
            <style>{THEMES_CSS}</style>
            <style>{`
                .shell.neo .main { background: transparent !important; position: relative; z-index: 2; }
                .shell.neo:not(.cyber) .tag, .shell.neo:not(.cyber) .stat-code { display: none !important; }
            `}</style>

            {/* JS bilan harakatlanuvchi Moving Blur sharlari (faqat Kiber mavzuda) */}
            {active === 'music' && <MusicBg />}
            {active === 'daftar' && <DaftarBg />}
            {active === 'cyber' && prefs.motion && <div ref={orbsBox} className="cy-bg" aria-hidden="true">
                {ORBS.map((o, i) => (
                    <div key={i} ref={el => { orbRefs.current[i] = el; }} className="cy-orb"
                        style={{ width: o.size, height: o.size, background: `radial-gradient(circle, rgba(${o.c},${o.a}) 0%, rgba(${o.c},0) 68%)` }} />
                ))}
                {prefs.hud && <CyberHud />}
            </div>}

            {sidebarOpen && <div className="backdrop" onClick={() => setSidebarOpen(false)} />}
            <aside className={`sidebar ${sidebarOpen ? 'open' : ''}`}>
                <div className="brand"><div className="brand-logo">{company.logo ? <img src={company.logo} alt="" /> : <Shield size={22} />}</div><div><b>{company.name}</b><span>{company.tagline}</span></div></div>
                <nav>
                    {menu.map(m => (
                        <button key={m.id} className={page === m.id ? 'active' : ''} onClick={() => go(m.id)}>
                            <m.icon size={19} />{m.label}
                            {counts[m.id] !== undefined && <em className="nav-count">{counts[m.id]}</em>}
                        </button>
                    ))}
                </nav>
                <div className="acct-wrap" ref={acctRef}>
                    <button className="acct" onClick={() => setAcctOpen(o => !o)} aria-expanded={acctOpen}>
                        <span className="avatar lg">{initials(adminName)}</span>
                        <div><b>{adminName}</b><span>{roleLabel}</span></div>
                        <ChevronDown size={16} className={acctOpen ? 'flip' : ''} />
                    </button>
                    {acctOpen && <div className="acct-menu">
                        <div className="am-head"><span className="avatar lg">{initials(adminName)}</span>
                            <div><b>{adminName}</b><span>{loadError ? 'Server ulanmagan' : lastSync ? `Yangilangan: ${lastSync.toTimeString().slice(0, 5)}` : roleLabel}</span></div></div>
                        <div className="am-label">Mavzu</div>
                        <div className="am-dots">{ALL_THEMES.map(t => <button key={t.id} title={t.label} className={themeId === t.id ? 'on' : ''} style={{ background: `linear-gradient(135deg, ${t.dot[0]} 50%, ${t.dot[1]} 50%)` }} onClick={(e) => applyTheme(t.id, e)} />)}</div>
                        <button className="am-more" onClick={() => { setAcctOpen(false); setModal('themes'); }}><Palette size={14} /> Barcha mavzular va ranglar…</button>
                        <div className="am-sep" />
                        <button onClick={() => go('profile')}><User size={15} /> Profil sozlamalari</button>
                        <button onClick={() => { setAcctOpen(false); setCoOpen(true); }}><Building2 size={15} /> Kompaniya ma'lumotlari</button>
                        <button onClick={() => go('profile')}><Lock size={15} /> Parolni o'zgartirish</button>
                        <button onClick={() => { setAcctOpen(false); setLoading(true); fetchData(); }}><RefreshCw size={15} /> Ma'lumotlarni yangilash</button>
                        <button onClick={() => { setAcctOpen(false); try { if (document.fullscreenElement) document.exitFullscreen(); else document.documentElement.requestFullscreen(); } catch { /* ignore */ } }}><Maximize size={15} /> To'liq ekran</button>
                        <button onClick={() => { setAcctOpen(false); setModal('help'); }}><Keyboard size={15} /> Tezkor tugmalar</button>
                        <button onClick={() => { setAcctOpen(false); try { navigator.clipboard.writeText(window.location.origin + '/login'); notify('Kirish havolasi nusxalandi'); } catch { notify('Nusxalab bo\'lmadi', 'err'); } }}><Copy size={15} /> Havolani nusxalash</button>
                        <div className="am-sep" />
                        <button className="out" onClick={logout}><LogOut size={15} /> Chiqish</button>
                    </div>}
                </div>
            </aside>

            <div className="main">
                <header className="topbar">
                    <button className="menu-btn" onClick={() => setSidebarOpen(true)}><Menu size={22} /></button>
                    <div className="search"><Search size={17} />
                        <input
                            ref={searchRef}
                            placeholder={globalSearch ? "Qidirish: o'quvchi, o'qituvchi, kurs, guruh..." : `Qidirish: ${current?.label.toLowerCase()}...`}
                            value={query}
                            onChange={e => { setQuery(e.target.value); setSearchOpen(true); }}
                            onFocus={() => setSearchOpen(true)}
                            onBlur={() => setSearchOpen(false)}
                            onKeyDown={onSearchKey}
                        />
                        {query && <button className="search-clear" title="Tozalash" onMouseDown={e => e.preventDefault()} onClick={() => setQuery('')}><X size={15} /></button>}
                        {globalSearch && searchOpen && q && (
                            <div className="search-pop" onMouseDown={e => e.preventDefault()}>
                                {hitGroups.length ? hitGroups.map(g => (
                                    <div key={g.id} className="sp-group">
                                        <div className="sp-title"><g.icon size={13} color={g.color} /> {g.label}</div>
                                        {g.items.map(it => (
                                            <button key={it.key} className="sp-item" onClick={() => go(g.id, it.title)}>
                                                <b>{it.title}</b><span>{it.sub}</span>
                                            </button>
                                        ))}
                                    </div>
                                )) : <div className="sp-empty">Hech narsa topilmadi</div>}
                            </div>
                        )}
                    </div>
                    <button className={`sys-pill ${loadError ? 'err' : loading ? 'wait' : 'ok'}`} title={`${loadError ? 'Ulanish xatosi' : loading ? 'Ulanmoqda' : 'Tizim faol'} · yangilash`} aria-label="Ma'lumotlarni yangilash" onClick={() => { setLoading(true); fetchData(); }}><i /><RefreshCw size={15} className={loading ? 'spin' : ''} /></button>
                    <button className="theme-btn" onClick={cycleTheme} title="Mavzuni almashtirish">
                        {(() => { const T = ALL_THEMES.find(t => t.id === themeId) || THEMES[0]; return <><T.icon size={15} />{T.short}</>; })()}
                    </button>
                    <div className="co-wrap" ref={coRef}>
                        <button className="profile company-chip" title="Kompaniya ma'lumotlari" onClick={() => { setAcctOpen(false); setCoOpen(o => !o); }} aria-expanded={coOpen}>
                        <span className="co-logo">{company.logo ? <img src={company.logo} alt="" /> : (company.name || 'S').slice(0, 1).toUpperCase()}</span>
                        <div><b>{company.name}</b><span>Kompaniya</span></div><ChevronDown size={15} />
                    </button>
                        {coOpen && <div className="co-pop">{renderCompany()}</div>}
                    </div>
                </header>

                <main className="content">
                    {loadError && (
                        <div className="banner"><AlertCircle size={18} /> Ma'lumotlarni yuklab bo'lmadi: {loadError}
                            <button onClick={fetchData}>Qayta urinish</button></div>
                    )}
                    {loading ? <div className="loading"><div className="spinner" />Yuklanmoqda... (server uyg'onishi 1 daqiqagacha olishi mumkin)</div> : <div key={page} className="page-anim">{renderPage()}</div>}
                    {!loading && active === 'cyber' && prefs.motion && <div key={`sw-${page}`} className="cy-sweep" aria-hidden="true" />}
                </main>
            </div>

            {modal && (
                <div className={`modal-bg${modal === 'themes' ? ' themes-bg' : ''}`} onClick={closeModal}>
                    <div className={`modal${modal === 'themes' ? ' themes-modal' : ''}`} onClick={e => e.stopPropagation()}>
                        <div className="modal-head">
                            <h3>{isUserModal ? (editId ? (modal === 'student' ? "O'quvchini tahrirlash" : "O'qituvchini tahrirlash") : modal === 'student' ? "Yangi o'quvchi" : "Yangi o'qituvchi") : modal === 'role' ? (editId ? 'Rolni tahrirlash' : 'Yangi rol') : modal === 'staff' ? (editId ? 'Xodimni tahrirlash' : 'Yangi xodim') : modal === 'course' ? (editId ? 'Kursni tahrirlash' : 'Yangi kurs') : modal === 'help' ? 'Tezkor tugmalar' : modal === 'themes' ? 'Mavzular' : (editId ? 'Guruhni tahrirlash' : 'Yangi guruh')}</h3>
                            <button className="icon-btn" onClick={closeModal}><X size={18} /></button>
                        </div>

                        {modal === 'themes' && renderThemes()}

                        {modal === 'help' && (
                            <dl className="kv keys">
                                <div><dt>Qidiruvga o'tish</dt><dd><kbd>/</kbd></dd></div>
                                <div><dt>Qidiruvdan natijaga o'tish</dt><dd><kbd>Enter</kbd></dd></div>
                                <div><dt>Oyna / qidiruv / menyuni yopish</dt><dd><kbd>Esc</kbd></dd></div>
                                <div><dt>Mavzuni almashtirish</dt><dd><kbd>T</kbd></dd></div>
                            </dl>
                        )}

                        {isUserModal && (
                            <form className="form" onSubmit={createUser}>
                                <label>F.I.SH<input value={newUser.name} onChange={e => setNewUser({ ...newUser, name: e.target.value })} required /></label>
                                <div className="two">
                                    <label>Login<input value={newUser.username} onChange={e => setNewUser({ ...newUser, username: e.target.value })} required /></label>
                                    <label>{editId ? 'Yangi parol (ixtiyoriy)' : 'Parol (email bo\'lmasa)'}<input type="password" placeholder={editId ? "Bo'sh qoldirsangiz o'zgarmaydi" : 'Email kiritsangiz shart emas'} value={newUser.password} onChange={e => setNewUser({ ...newUser, password: e.target.value })} required={!editId && !newUser.email} minLength={3} /></label>
                                </div>
                                <label>Email{!editId && ' (taklif uchun)'}<input type="email" placeholder="ism@gmail.com" value={newUser.email || ''} onChange={e => setNewUser({ ...newUser, email: e.target.value })} /></label>
                                {newUser.role === 'teacher' && isOwner && (
                                    <label>Rol va ruxsatlar
                                        <select value={newUser.role_id || ''} onChange={e => setNewUser({ ...newUser, role_id: e.target.value, permissions: roles.find(r => String(r.id) === e.target.value)?.permissions || TEACHER_DEFAULT })}>
                                            <option value="">O'qituvchi (standart: faqat o'z guruhlari)</option>
                                            {roles.map(r => <option key={r.id} value={r.id}>{r.name}</option>)}
                                        </select>
                                    </label>
                                )}
                                {newUser.role === 'teacher' && isOwner && editId && <PermMatrix value={newUser.permissions || []} onChange={permissions => setNewUser({ ...newUser, permissions })} />}
                                <button className="btn primary" disabled={busy}>{editId ? 'Saqlash' : 'Profilni yaratish'}</button>
                            </form>
                        )}

                        {modal === 'role' && (
                            <form className="form" onSubmit={saveRole}>
                                <label>Rol nomi<input placeholder="Masalan: Qabul menejeri" value={newRole.name} onChange={e => setNewRole({ ...newRole, name: e.target.value })} required /></label>
                                <div className="perm-grid">
                                    <div className="perm-h"><span>Bo'lim</span><span>Ko'rish</span><span>Tahrirlash</span></div>
                                    {PERM_SECTIONS.map(([k, l]) => (
                                        <div className="perm-r" key={k}><b>{l}</b>
                                            <label><input type="checkbox" checked={newRole.permissions.includes(`${k}.view`)} onChange={() => togglePerm(`${k}.view`)} /></label>
                                            <label><input type="checkbox" checked={newRole.permissions.includes(`${k}.edit`)} onChange={() => togglePerm(`${k}.edit`)} /></label>
                                        </div>
                                    ))}
                                </div>
                                <p className="hint">Dashboard va Sozlamalar hammaga ochiq. "Tahrirlash" qo'shish, o'zgartirish va o'chirishga ruxsat beradi.</p>
                                <button className="btn primary" disabled={busy}>{editId ? 'Saqlash' : "Rolni qo'shish"}</button>
                            </form>
                        )}

                        {modal === 'staff' && (
                            <form className="form" onSubmit={saveStaff}>
                                <label>F.I.SH<input value={newStaff.name} onChange={e => setNewStaff({ ...newStaff, name: e.target.value })} required /></label>
                                <div className="two">
                                    <label>Login<input value={newStaff.username} onChange={e => setNewStaff({ ...newStaff, username: e.target.value })} required /></label>
                                    <label>Email<input type="email" placeholder="xodim@gmail.com" value={newStaff.email || ''} onChange={e => setNewStaff({ ...newStaff, email: e.target.value })} required={!editId} /></label>
                                </div>
                                {editId ? <label>Yangi parol (ixtiyoriy)<input type="text" placeholder="Bo'sh qoldirsangiz o'zgarmaydi" value={newStaff.password} onChange={e => setNewStaff({ ...newStaff, password: e.target.value })} /></label>
                                    : <p className="hint">Xodimga email orqali taklif havolasi yuboriladi. Parolni u o'zi o'rnatadi.</p>}
                                {!newStaff.owner && <label>Rol
                                    <select value={newStaff.role_id} onChange={e => setNewStaff({ ...newStaff, role_id: e.target.value, permissions: roles.find(r => String(r.id) === e.target.value)?.permissions || [] })} required>
                                        <option value="">Rolni tanlang</option>
                                        {roles.map(r => <option key={r.id} value={r.id}>{r.name}</option>)}
                                    </select>
                                </label>}
                                {!newStaff.owner && <><span className="hint">Ruxsatlar (rol tanlansa o'zi to'ldiriladi, keyin shu odamga alohida o'zgartirish mumkin):</span>
                                    <PermMatrix value={newStaff.permissions || []} onChange={permissions => setNewStaff({ ...newStaff, permissions })} /></>}
                                {!roles.length && !newStaff.owner && <p className="hint bad">Avval "Rol qo'shish" orqali rol yarating.</p>}
                                <button className="btn primary" disabled={busy}>{editId ? 'Saqlash' : 'Taklif yuborish'}</button>
                            </form>
                        )}

                        {modal === 'course' && (
                            <form className="form" onSubmit={createCourse}>
                                <label>Nomi<input placeholder="Masalan: Ingliz tili" value={newCourse.name} onChange={e => setNewCourse({ ...newCourse, name: e.target.value })} required /></label>
                                <label>Narxi (so'm, oyiga)<input type="number" value={newCourse.price} onChange={e => setNewCourse({ ...newCourse, price: e.target.value })} required /></label>
                                <label>Tavsif (ixtiyoriy)<input placeholder="Kurs haqida qisqacha" value={newCourse.description} onChange={e => setNewCourse({ ...newCourse, description: e.target.value })} /></label>
                                <button className="btn primary" disabled={busy}>{editId ? 'Saqlash' : "Kursni qo'shish"}</button>
                            </form>
                        )}

                        {modal === 'group' && (
                            <form className="form" onSubmit={createGroup}>
                                {(!courses.length || !teachers.length) && (
                                    <div className="need">
                                        <b>Guruh ochish uchun avval kerak:</b>
                                        <div className="need-row">
                                            {!courses.length && <button type="button" className="btn ghost" onClick={() => { setReturnTo('group'); setModal('course'); }}><Plus size={15} /> Kurs qo'shish</button>}
                                            {!teachers.length && <button type="button" className="btn ghost" onClick={() => { setReturnTo('group'); setNewUser({ ...newUser, role: 'teacher' }); setModal('teacher'); }}><Plus size={15} /> O'qituvchi qo'shish</button>}
                                        </div>
                                    </div>
                                )}
                                <label>Guruh nomi<input placeholder="Masalan: EN-1" value={newGroup.name} onChange={e => setNewGroup({ ...newGroup, name: e.target.value })} required /></label>
                                <div className="two">
                                    <label>Kurs<select value={newGroup.course_id} onChange={e => setNewGroup({ ...newGroup, course_id: e.target.value })} required>
                                        <option value="">Tanlang</option>{courses.map(c => <option key={c.id} value={c.id}>{c.name}</option>)}</select></label>
                                    <label>O'qituvchi<select value={newGroup.teacher_id} onChange={e => setNewGroup({ ...newGroup, teacher_id: e.target.value })} required>
                                        <option value="">Tanlang</option>{teachers.map(t => <option key={t.id} value={t.id}>{t.name}</option>)}</select></label>
                                </div>
                                <div className="two">
                                    <label>Kunlar<input placeholder="Toq / Juft" value={newGroup.days} onChange={e => setNewGroup({ ...newGroup, days: e.target.value })} required /></label>
                                    <label>Boshlanish vaqti<input type="time" value={newGroup.start_time} onChange={e => setNewGroup({ ...newGroup, start_time: e.target.value })} required /></label>
                                </div>
                                <button className="btn primary" disabled={busy || !courses.length || !teachers.length}>{editId ? 'Saqlash' : 'Guruhni yaratish'}</button>
                            </form>
                        )}
                    </div>
                </div>
            )}

            {drawer && (() => {
                const c = courses.find(x => x.id === drawer);
                if (!c) return null;
                const gs = groups.filter(g => g.course_id === c.id);
                const tmap = {};
                gs.forEach(g => { if (g.teacher) { (tmap[g.teacher.id] = tmap[g.teacher.id] || { t: g.teacher, gs: [] }).gs.push(g); } });
                const ts = Object.values(tmap);
                const rowsInfo = [['Kurs ID', code('CRS', c.id)], ['Oylik narx', `${money(c.price)} so'm`], ['Tavsif', c.description || '-'], ['Guruhlar soni', `${gs.length} ta`], ["O'qituvchilar soni", `${ts.length} ta`], ['Oylik tushum (taxminiy)', `${money(c.price * gs.length)} so'm`], ["Qo'shilgan", c.created_at ? timeAgo(c.created_at) : '-']];
                return (
                    <div className="drawer-bg" onClick={() => setDrawer(null)}>
                        <aside className="drawer" onClick={e => e.stopPropagation()}>
                            <div className="drawer-head">
                                <h3>{c.name}</h3>
                                <span className="dbadge">{gs.length ? 'Faol' : 'Guruhsiz'}</span>
                                <span className="grow" />
                                {can('courses.edit') && <><button className="btn ghost sm" onClick={() => { setDrawer(null); openEditCourse(c); }}><Pencil size={14} /> Tahrirlash</button>
                                <button className="btn danger sm" onClick={() => { setDrawer(null); deleteCourse(c); }}><Trash2 size={14} /> O'chirish</button></>}
                                <button className="icon-btn" onClick={() => setDrawer(null)}><X size={18} /></button>
                            </div>
                            <div className="dtabs">{[['info', 'Umumiy'], ['groups', `Guruhlar (${gs.length})`], ['teachers', `O'qituvchilar (${ts.length})`]].map(([id, l]) => <button key={id} className={drawerTab === id ? 'on' : ''} onClick={() => setDrawerTab(id)}>{l}</button>)}</div>
                            <div className="dbody">
                                {drawerTab === 'info' && <div className="dcard"><h4>Kurs ma'lumotlari</h4>{rowsInfo.map(([k, v]) => <div className="drow" key={k}><span>{k}</span><b>{v}</b></div>)}</div>}
                                {drawerTab === 'groups' && (gs.length ? gs.map(g => (
                                    <div className="dcard dlink" key={g.id} onClick={() => { setDrawer(null); go('groups', g.name); }}>
                                        <div className="drow"><b>{g.name}</b><span>{String(g.start_time || '').slice(0, 5)}</span></div>
                                        <div className="drow"><span>{g.teacher?.name || 'Tayinlanmagan'}</span><span>{g.days}</span></div>
                                    </div>
                                )) : <Empty text="Bu kursda hali guruh yo'q" />)}
                                {drawerTab === 'teachers' && (ts.length ? ts.map(({ t, gs: tg }) => (
                                    <div className="dcard dlink" key={t.id} onClick={() => { setDrawer(null); go('teachers', t.name); }}>
                                        <div className="drow"><b>{t.name}</b><span>{tg.length} ta guruh</span></div>
                                        <div className="drow"><span>@{t.username}</span><span>{tg.map(g => g.name).join(', ')}</span></div>
                                    </div>
                                )) : <Empty text="O'qituvchi tayinlanmagan" />)}
                            </div>
                        </aside>
                    </div>
                );
            })()}
            {gDrawer && (() => {
                const g = groups.find(x => x.id === gDrawer.id);
                if (!g) return null;
                const mem = g.students || [];
                const memIds = new Set(mem.map(x => x.id));
                const free = students.filter(x => !memIds.has(x.id) && (!gDrawer.q || `${x.name} ${x.username}`.toLowerCase().includes(gDrawer.q.toLowerCase())));
                const setD = (patch) => setGDrawer({ ...gDrawer, ...patch });
                const tg = (id) => { const n = new Set(gDrawer.add); n.has(id) ? n.delete(id) : n.add(id); setD({ add: n }); };
                const allSel = free.length > 0 && free.every(x => gDrawer.add.has(x.id));
                const info = [['Guruh ID', code('GRP', g.id)], ['Kurs', g.course?.name || '-'], ["O'qituvchi", g.teacher?.name || 'Tayinlanmagan'], ['Dars kunlari', g.days || '-'], ['Boshlanish vaqti', String(g.start_time || '').slice(0, 5) || '-'], ["O'quvchilar soni", `${mem.length} ta`], ['Oylik tushum (taxminiy)', `${money((g.course?.price || 0) * mem.length)} so'm`]];
                return (
                    <div className="drawer-bg" onClick={() => setGDrawer(null)}>
                        <aside className="drawer" onClick={e => e.stopPropagation()}>
                            <div className="drawer-head">
                                <h3>{g.name}</h3>
                                <span className="dbadge">{g.course?.name || 'Kurssiz'}</span>
                                <span className="grow" />
                                {can('groups.edit') && <><button className="btn ghost sm" onClick={() => { setGDrawer(null); openEditGroup(g); }}><Pencil size={14} /> Tahrirlash</button>
                                <button className="btn danger sm" onClick={() => { setGDrawer(null); deleteGroup(g); }}><Trash2 size={14} /> O'chirish</button></>}
                                <button className="icon-btn" onClick={() => setGDrawer(null)}><X size={18} /></button>
                            </div>
                            <div className="dtabs">{[['info', 'Umumiy'], ['students', `O'quvchilar (${mem.length})`], ...(can('groups.edit') ? [['add', "O'quvchi qo'shish"]] : [])].map(([id, l]) => <button key={id} className={gDrawer.tab === id ? 'on' : ''} onClick={() => setD({ tab: id })}>{l}</button>)}</div>
                            <div className="dbody">
                                {gDrawer.tab === 'info' && <div className="dcard"><h4>Guruh ma'lumotlari</h4>{info.map(([k, v]) => <div className="drow" key={k}><span>{k}</span><b>{v}</b></div>)}</div>}
                                {gDrawer.tab === 'students' && (mem.length ? mem.map(x => (
                                    <div className="dcard" key={x.id}>
                                        <div className="drow"><span className="person"><span className="avatar">{initials(x.name)}</span><span className="pn"><b>{x.name}</b><small>@{x.username}</small></span></span>
                                            {can('groups.edit') && <button className="icon-btn danger" title="Guruhdan chiqarish" disabled={busy} onClick={() => putGroupStudents(g, mem.filter(m => m.id !== x.id).map(m => m.id), "O'quvchi guruhdan chiqarildi")}><X size={15} /></button>}</div>
                                    </div>
                                )) : <Empty text="Bu guruhda hali o'quvchi yo'q" />)}
                                {gDrawer.tab === 'add' && (<>
                                    <div className="search mini"><Search size={15} /><input placeholder="O'quvchi qidirish..." value={gDrawer.q} onChange={e => setD({ q: e.target.value })} /></div>
                                    {free.length > 0 && <label className="stu-row"><input type="checkbox" checked={allSel} onChange={() => setD({ add: allSel ? new Set() : new Set([...gDrawer.add, ...free.map(x => x.id)]) })} /><b>Hammasini tanlash ({free.length})</b></label>}
                                    <div className="stu-pick">{free.length ? free.map(x => (
                                        <label key={x.id} className={`stu-row${gDrawer.add.has(x.id) ? ' on' : ''}`}>
                                            <input type="checkbox" checked={gDrawer.add.has(x.id)} onChange={() => tg(x.id)} />
                                            <span className="avatar">{initials(x.name)}</span>
                                            <span className="pn"><b>{x.name}</b><small>@{x.username}</small></span>
                                        </label>
                                    )) : <Empty text={students.length ? "Qo'shiladigan o'quvchi qolmadi" : "Avval o'quvchi qo'shing"} />}</div>
                                    <button className="btn primary" disabled={busy || !gDrawer.add.size} onClick={() => putGroupStudents(g, [...memIds, ...gDrawer.add], `${gDrawer.add.size} ta o'quvchi qo'shildi`)}><Plus size={15} /> Qo'shish ({gDrawer.add.size})</button>
                                </>)}
                            </div>
                        </aside>
                    </div>
                );
            })()}
            {pDrawer && (() => {
                const isT = pDrawer.role === 'teacher';
                const u = (isT ? teachers : students).find(x => x.id === pDrawer.id);
                if (!u) return null;
                const mine = isT ? groups.filter(g => String(g.teacher_id) === String(u.id)) : groups.filter(g => (g.students || []).some(x => x.id === u.id));
                const stuMap = {};
                if (isT) mine.forEach(g => (g.students || []).forEach(x => { (stuMap[x.id] = stuMap[x.id] || { ...x, gs: [] }).gs.push(g.name); }));
                const stus = Object.values(stuMap);
                const courseNames = [...new Set(mine.map(g => g.course?.name).filter(Boolean))];
                const setT = (tab) => setPDrawer({ ...pDrawer, tab });
                const info = isT
                    ? [['ID', code('TCH', u.id)], ['Login', `@${u.username}`], ['Guruhlar soni', `${mine.length} ta`], ["O'quvchilar soni", `${stus.length} ta`], ['Kurslar', courseNames.join(', ') || '-'], ["Qo'shilgan", u.created_at ? timeAgo(u.created_at) : '-']]
                    : [['ID', code('STU', u.id)], ['Login', `@${u.username}`], ['Guruhlar soni', `${mine.length} ta`], ['Kurslar', courseNames.join(', ') || '-'], ["Qo'shilgan", u.created_at ? timeAgo(u.created_at) : '-']];
                const tabs = isT ? [['info', 'Umumiy'], ['groups', `Guruhlar (${mine.length})`], ['students', `O'quvchilar (${stus.length})`]] : [['info', 'Umumiy'], ['groups', `Guruhlar (${mine.length})`]];
                return (
                    <div className="drawer-bg" onClick={() => setPDrawer(null)}>
                        <aside className="drawer" onClick={e => e.stopPropagation()}>
                            <div className="drawer-head">
                                <h3>{u.name}</h3>
                                <span className="dbadge">{isT ? "O'qituvchi" : "O'quvchi"}</span>
                                <span className="grow" />
                                {can(`${pDrawer.role}s.edit`) && <><button className="btn ghost sm" onClick={() => { setPDrawer(null); openEditUser(u, pDrawer.role); }}><Pencil size={14} /> Tahrirlash</button>
                                <button className="btn danger sm" onClick={() => { setPDrawer(null); deleteUser(u.id, pDrawer.role, u.name); }}><Trash2 size={14} /> O'chirish</button></>}
                                <button className="icon-btn" onClick={() => setPDrawer(null)}><X size={18} /></button>
                            </div>
                            <div className="dtabs">{tabs.map(([id, l]) => <button key={id} className={pDrawer.tab === id ? 'on' : ''} onClick={() => setT(id)}>{l}</button>)}</div>
                            <div className="dbody">
                                {pDrawer.tab === 'info' && <div className="dcard"><h4>{isT ? "O'qituvchi" : "O'quvchi"} ma'lumotlari</h4>{info.map(([k, v]) => <div className="drow" key={k}><span>{k}</span><b>{v}</b></div>)}</div>}
                                {pDrawer.tab === 'groups' && (mine.length ? mine.map(g => (
                                    <div className="dcard dlink" key={g.id} onClick={() => { if (!can('groups.view')) return; setPDrawer(null); openGroupDrawer(g); setPage('groups'); }}>
                                        <div className="drow"><b>{g.name}</b><span>{g.course?.name || '-'}</span></div>
                                        <div className="drow"><span>{isT ? `${g.students_count ?? (g.students || []).length} ta o'quvchi` : (g.teacher?.name || 'Tayinlanmagan')}</span><span>{g.days} · {String(g.start_time || '').slice(0, 5)}</span></div>
                                    </div>
                                )) : <Empty text={isT ? "Guruh biriktirilmagan" : "Hali guruhga qo'shilmagan"} />)}
                                {pDrawer.tab === 'students' && (stus.length ? stus.map(x => (
                                    <div className="dcard" key={x.id}><div className="drow"><span className="person"><span className="avatar">{initials(x.name)}</span><span className="pn"><b>{x.name}</b><small>@{x.username}</small></span></span><span>{x.gs.join(', ')}</span></div></div>
                                )) : <Empty text="Guruhlarda o'quvchi yo'q" />)}
                            </div>
                        </aside>
                    </div>
                );
            })()}
            {inviteInfo && (
                <div className="modal-bg" style={{ zIndex: 120 }} onClick={() => setInviteInfo(null)}>
                    <div className="modal confirm" onClick={e => e.stopPropagation()}>
                        <div className="modal-head"><h3>Taklif tayyor</h3><button className="icon-btn" onClick={() => setInviteInfo(null)}><X size={18} /></button></div>
                        {inviteInfo.mail_sent
                            ? <p style={{ margin: '4px 0 10px', fontSize: 15 }}><b>{inviteInfo.name}</b> ga <b>{inviteInfo.email}</b> manziliga taklif yuborildi. U havola orqali parolini o'zi o'rnatadi.</p>
                            : <p className="hint bad" style={{ margin: '4px 0 10px' }}>{inviteInfo.email ? "Email yuborilmadi." : "Email kiritilmagan."}{inviteInfo.mail_error && <><br /><b>Sabab: {inviteInfo.mail_error}</b><br /></>} Havolani o'zingiz {inviteInfo.name} ga yuboring:</p>}
                        <div style={{ display: 'flex', gap: 8 }}>
                            <input readOnly value={inviteInfo.invite_url} onFocus={e => e.target.select()} style={{ flex: 1, minWidth: 0, background: 'rgba(255,255,255,.05)', color: 'inherit', border: '1px solid rgba(255,255,255,.14)', borderRadius: 10, padding: '9px 12px', font: 'inherit', fontSize: 13 }} />
                            <button className="btn ghost" onClick={() => { try { navigator.clipboard.writeText(inviteInfo.invite_url); notify('Havola nusxalandi'); } catch { notify('Nusxalab bo\'lmadi', 'err'); } }}><Copy size={15} /> Nusxalash</button>
                        </div>
                        <p className="hint" style={{ marginTop: 10 }}>Havola 72 soat amal qiladi.</p>
                    </div>
                </div>
            )}

            {confirmDiscard && (
                <div className="modal-bg" style={{ zIndex: 120 }} onClick={() => setConfirmDiscard(false)}>
                    <div className="modal confirm" onClick={e => e.stopPropagation()}>
                        <div className="modal-head"><h3>O'zgarishlar saqlanmagan</h3></div>
                        <p style={{ margin: '4px 0 6px', fontSize: 15 }}>Kiritilgan ma'lumotlar saqlanmadi. Chiqib ketsangiz, ular yo'qoladi.</p>
                        <div className="two-btn" style={{ marginTop: 14 }}>
                            <button className="btn danger" onClick={hardClose}>Tashlab yuborish</button>
                            <button className="btn primary" autoFocus onClick={() => setConfirmDiscard(false)}>Davom etish</button>
                        </div>
                    </div>
                </div>
            )}

            {confirmDel && (
                <div className="modal-bg" onClick={() => setConfirmDel(null)}>
                    <div className="modal confirm" onClick={e => e.stopPropagation()}>
                        <div className="modal-head"><h3>O'chirishni tasdiqlang</h3><button className="icon-btn" onClick={() => setConfirmDel(null)}><X size={18} /></button></div>
                        <p style={{ margin: '4px 0 6px', fontSize: 15 }}>{confirmDel.text}</p>
                        {confirmDel.warn && <p className="hint bad" style={{ margin: '0 0 6px' }}>{confirmDel.warn}</p>}
                        <p className="hint">Bu amalni qaytarib bo'lmaydi.</p>
                        <div className="two-btn" style={{ marginTop: 14 }}>
                            <button className="btn ghost" onClick={() => setConfirmDel(null)}>Bekor qilish</button>
                            <button className="btn danger" disabled={busy} onClick={confirmDel.onYes}><Trash2 size={15} /> O'chirish</button>
                        </div>
                    </div>
                </div>
            )}

            {toast && <div className={`toast ${toast.type}`}>{toast.type === 'ok' ? <CheckCircle2 size={18} /> : <AlertCircle size={18} />}{toast.text}</div>}
        </div>
    );
}

export default AdminDashboard;
