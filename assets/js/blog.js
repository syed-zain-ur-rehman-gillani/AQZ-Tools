/* ─────────────────────────────────────────────
   AQZTools — Blog / Post page interactivity
   - Sticky reading progress bar
   - Auto-built table of contents (from h2/h3 in .post-content)
   - Active TOC highlighting on scroll (IntersectionObserver)
   - Sticky vertical share rail show/hide
   - Copy-link button on the share rail
   - Smooth scroll for in-page TOC anchors with header offset
   ───────────────────────────────────────────── */

(() => {
    // Match the old `.post-article` or the new `.bp-post-article` wrapper.
    // (`.bp-post` was the original CSS name but the rendered class is
    //  `bp-post-article` — keep both so legacy templates still work.)
    const isPostPage = !!document.querySelector('.post-article, .bp-post, .bp-post-article');
    if (!isPostPage) return;

    /* ════════════════════════════════════════
       READING PROGRESS BAR
       ════════════════════════════════════════ */

    const elProgress = document.querySelector('[data-post-progress-fill]');
    const elArticle  = document.querySelector('.post-content');

    const updateProgress = () => {
        if (!elProgress || !elArticle) return;
        const r = elArticle.getBoundingClientRect();
        const total = elArticle.offsetHeight - window.innerHeight;
        // -r.top = how many px of the article have scrolled past the viewport top
        const scrolled = Math.min(Math.max(-r.top, 0), Math.max(total, 1));
        const pct = total > 0 ? (scrolled / total) * 100 : 0;
        elProgress.style.width = pct.toFixed(1) + '%';
    };

    window.addEventListener('scroll', updateProgress, { passive: true });
    window.addEventListener('resize', updateProgress);
    updateProgress();

    /* ════════════════════════════════════════
       AUTO TABLE OF CONTENTS
       Build from h2 + h3 inside .post-content
       Slug-ifies any heading missing an id
       ════════════════════════════════════════ */

    const elTocCard = document.querySelector('[data-toc-card]');
    const elTocNav  = document.querySelector('[data-toc-nav]');
    const elContent = document.querySelector('.post-content');

    const slugify = (str) => str
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9\s-]/g, '')
        .replace(/\s+/g, '-')
        .replace(/-+/g, '-')
        .replace(/^-|-$/g, '');

    let tocLinks = [];
    let tocTargets = [];

    if (elTocCard && elTocNav && elContent) {
        const headings = elContent.querySelectorAll('h2, h3');
        const usedIds = new Set();

        // Filter out hidden/empty headings; build entries
        const entries = [];
        headings.forEach(h => {
            const text = (h.textContent || '').trim();
            if (!text) return;
            // Ensure each heading has a unique id we can link to
            let id = h.id;
            if (!id) {
                id = slugify(text) || 'section';
                let suffix = 1;
                while (usedIds.has(id) || document.getElementById(id)) {
                    id = slugify(text) + '-' + ++suffix;
                }
                h.id = id;
            }
            usedIds.add(id);
            entries.push({ id, text, level: h.tagName.toLowerCase(), node: h });
        });

        // Need at least 2 headings to be useful
        if (entries.length >= 2) {
            elTocCard.hidden = false;
            const isOrderedList = elTocNav.tagName === 'OL';
            entries.forEach(e => {
                const a = document.createElement('a');
                a.href = '#' + e.id;
                a.dataset.tocFor = e.id;
                a.textContent = e.text;
                if (e.level === 'h3') a.classList.add('toc-sub');
                if (isOrderedList) {
                    // In-content TOC uses <ol><li><a></a></li></ol> for browser-numbered items
                    const li = document.createElement('li');
                    if (e.level === 'h3') li.classList.add('toc-sub');
                    li.appendChild(a);
                    elTocNav.appendChild(li);
                } else {
                    elTocNav.appendChild(a);
                }
            });
            tocLinks = Array.from(elTocNav.querySelectorAll('a'));
            tocTargets = entries.map(e => e.node);

            /* ── Active section highlighting ───────────────── */
            const setActive = (id) => {
                tocLinks.forEach(l => l.classList.toggle('active', l.dataset.tocFor === id));
            };

            const observer = new IntersectionObserver(
                (items) => {
                    // Find the topmost intersecting heading
                    const visible = items
                        .filter(i => i.isIntersecting)
                        .sort((a, b) => a.target.getBoundingClientRect().top - b.target.getBoundingClientRect().top);
                    if (visible.length) setActive(visible[0].target.id);
                },
                { rootMargin: '-15% 0px -70% 0px', threshold: [0, 1] }
            );
            tocTargets.forEach(t => observer.observe(t));

            /* ── Smooth scroll with offset for the progress bar ── */
            tocLinks.forEach(l => {
                l.addEventListener('click', (ev) => {
                    const id = l.dataset.tocFor;
                    const target = document.getElementById(id);
                    if (!target) return;
                    ev.preventDefault();
                    const top = target.getBoundingClientRect().top + window.scrollY - 88;
                    window.scrollTo({ top, behavior: 'smooth' });
                    history.replaceState(null, '', '#' + id);
                });
            });
        }
    }

    /* ════════════════════════════════════════
       STICKY VERTICAL SHARE RAIL
       Show only after the user scrolls past the hero, hide near the footer
       ════════════════════════════════════════ */

    const elRail = document.querySelector('[data-share-rail]');
    if (elRail) {
        const elHero = document.querySelector('.bp-post-hero, .post-hero');
        const elFooter = document.querySelector('footer, .footer-section, .site-footer')
                      || document.querySelector('.bp-related, .related-posts-section')
                      || document.querySelector('.bp-pn, .post-pn-section');

        const toggleRail = () => {
            const heroBottom = elHero ? elHero.getBoundingClientRect().bottom : 0;
            const footerTop = elFooter ? elFooter.getBoundingClientRect().top : Infinity;
            const showAfterHero = heroBottom < 80;            // hero scrolled past
            const hideNearFooter = footerTop < window.innerHeight + 40; // close to footer
            elRail.hidden = !(showAfterHero && !hideNearFooter);
        };
        window.addEventListener('scroll', toggleRail, { passive: true });
        window.addEventListener('resize', toggleRail);
        toggleRail();

        /* ── Copy-link button ────────────────────── */
        const copyBtn = elRail.querySelector('[data-copy-link]');
        copyBtn?.addEventListener('click', async () => {
            const url = copyBtn.dataset.copyLink || window.location.href.split('#')[0];
            try { await navigator.clipboard.writeText(url); }
            catch (_) {
                const ta = document.createElement('textarea');
                ta.value = url;
                document.body.appendChild(ta);
                ta.select();
                try { document.execCommand('copy'); } catch (_) {}
                ta.remove();
            }
            copyBtn.classList.add('copied');
            setTimeout(() => copyBtn.classList.remove('copied'), 1400);
        });
    }

    /* ════════════════════════════════════════
       BOOKMARK BUTTON (saves slug to localStorage)
       ════════════════════════════════════════ */

    const BOOKMARK_KEY = 'aqz-bookmarks-v1';

    const getBookmarks = () => {
        try { return JSON.parse(localStorage.getItem(BOOKMARK_KEY) || '[]'); }
        catch (_) { return []; }
    };

    document.querySelectorAll('[data-bookmark]').forEach(btn => {
        const slug = btn.dataset.bookmark;
        if (!slug) return;
        // Set initial active state if already bookmarked
        if (getBookmarks().includes(slug)) btn.classList.add('active');

        btn.addEventListener('click', () => {
            let list = getBookmarks();
            if (list.includes(slug)) {
                list = list.filter(s => s !== slug);
                btn.classList.remove('active');
            } else {
                list.push(slug);
                btn.classList.add('active');
            }
            try { localStorage.setItem(BOOKMARK_KEY, JSON.stringify(list)); } catch (_) {}
        });
    });

    /* ════════════════════════════════════════
       COMMENTS — server-backed via /api/comments.php
       Identity is anonymous: a per-browser author_id
       in localStorage acts as the "YOU" key.
       ════════════════════════════════════════ */

    const elComments = document.querySelector('[data-comments]');
    if (elComments) {
        const slug    = elComments.querySelector('[data-post-slug]')?.value || '';
        const apiUrl  = elComments.dataset.commentsApi || '/api/comments.php';
        const USER_ID_KEY   = 'aqz-user-id';
        const USER_NAME_KEY = 'aqz-user-name';

        // Persistent anonymous identity ────────
        const getUserId = () => {
            let id = '';
            try { id = localStorage.getItem(USER_ID_KEY) || ''; } catch (_) {}
            if (!id) {
                id = 'u-' + Math.random().toString(36).slice(2, 10) + '-' + Date.now().toString(36);
                try { localStorage.setItem(USER_ID_KEY, id); } catch (_) {}
            }
            return id;
        };
        const getUserName = () => {
            try { return localStorage.getItem(USER_NAME_KEY) || ''; } catch (_) { return ''; }
        };
        const setUserName = (n) => {
            try { localStorage.setItem(USER_NAME_KEY, n); } catch (_) {}
        };
        const userId = getUserId();

        // Helpers ──────────────────────────────
        const escapeHtml = (s) => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
        const hueOf = (s) => {
            let h = 0;
            for (let i = 0; i < s.length; i++) h = ((h << 5) - h) + s.charCodeAt(i) | 0;
            return Math.abs(h) % 360;
        };
        const avatarSvg = (name) => {
            const initials = (name || '?').trim().split(/\s+/).map(w => w[0] || '').join('').slice(0, 2).toUpperCase() || '?';
            const hue = hueOf(name || 'anon');
            const c1 = `hsl(${hue}, 65%, 55%)`;
            const c2 = `hsl(${(hue + 35) % 360}, 70%, 65%)`;
            const svg = `<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'>
                <defs><linearGradient id='g' x1='0' y1='0' x2='1' y2='1'>
                    <stop offset='0%' stop-color='${c1}'/><stop offset='100%' stop-color='${c2}'/>
                </linearGradient></defs>
                <rect width='64' height='64' rx='14' fill='url(#g)'/>
                <text x='32' y='40' font-family='-apple-system,Segoe UI,Roboto,sans-serif' font-size='26'
                      font-weight='800' fill='white' text-anchor='middle'>${escapeHtml(initials)}</text>
            </svg>`;
            return 'data:image/svg+xml;utf8,' + encodeURIComponent(svg);
        };
        const roleFor = (count) => {
            if (count >= 30) return { name: 'Pro',     emoji: '👑', cls: 'pro' };
            if (count >= 10) return { name: 'Regular', emoji: '⭐', cls: 'regular' };
            if (count >= 3)  return { name: 'Starter', emoji: '🔥', cls: 'starter' };
            return { name: 'Newbie', emoji: '🌱', cls: 'newbie' };
        };
        const timeAgo = (ts) => {
            // API returns unix seconds — convert to ms for diff math
            const ms = ts > 1e12 ? ts : ts * 1000;
            const diff = Math.floor((Date.now() - ms) / 1000);
            if (diff < 60) return 'just now';
            if (diff < 3600)    { const m  = Math.floor(diff / 60);     return `${m} minute${m === 1 ? '' : 's'} ago`; }
            if (diff < 86400)   { const h  = Math.floor(diff / 3600);   return `${h} hour${h === 1 ? '' : 's'} ago`; }
            if (diff < 2592000) { const d  = Math.floor(diff / 86400);  return `${d} day${d === 1 ? '' : 's'} ago`; }
            if (diff < 31536000){ const mo = Math.floor(diff / 2592000);return `${mo} month${mo === 1 ? '' : 's'} ago`; }
            const y = Math.floor(diff / 31536000); return `${y} year${y === 1 ? '' : 's'} ago`;
        };

        // DOM refs ─────────────────────────────
        const elInput      = elComments.querySelector('[data-composer-input]');
        const elName       = elComments.querySelector('[data-composer-name]');
        const elSubmit     = elComments.querySelector('[data-composer-submit]');
        const elCounter    = elComments.querySelector('[data-composer-counter]');
        const elStatus     = elComments.querySelector('[data-composer-status]');
        const elList       = elComments.querySelector('[data-comment-list]');
        const elEmpty      = elComments.querySelector('[data-comments-empty]');
        const elLoading    = elComments.querySelector('[data-comments-loading]');
        const elCount      = elComments.querySelector('[data-comments-count]');
        const elComposerAv = elComments.querySelector('[data-composer-avatar]');
        const elHoneypot   = elComments.querySelector('[data-composer-honeypot]');

        if (elName && getUserName()) elName.value = getUserName();

        const updateComposerAvatar = () => {
            const n = (elName?.value || getUserName() || 'You').trim() || 'You';
            if (elComposerAv) elComposerAv.style.backgroundImage = `url("${avatarSvg(n)}")`;
        };
        updateComposerAvatar();

        const updateCounter = () => {
            if (!elCounter || !elInput) return;
            const len = (elInput.value || '').length;
            elCounter.textContent = `${len} / 2000`;
            elCounter.classList.toggle('over', len > 1800);
        };

        let comments = [];

        const showStatus = (msg, type = 'info') => {
            if (!elStatus) return;
            elStatus.textContent = msg || '';
            elStatus.className = 'bp-composer-status' + (msg ? ' bp-composer-status-' + type : '');
            if (msg && type !== 'error') {
                setTimeout(() => { if (elStatus.textContent === msg) showStatus(''); }, 4000);
            }
        };

        const render = () => {
            if (elCount) elCount.textContent = `(${comments.length})`;
            if (elLoading) elLoading.hidden = true;

            if (!comments.length) {
                elList.innerHTML = '';
                if (elEmpty) elEmpty.hidden = false;
                return;
            }
            if (elEmpty) elEmpty.hidden = true;

            // Count comments per author_id for role badge consistency
            const counts = {};
            comments.forEach(c => { counts[c.author_id] = (counts[c.author_id] || 0) + 1; });

            elList.innerHTML = '';
            comments.forEach(c => {
                const role   = roleFor(counts[c.author_id] || 1);
                const isMine = c.author_id === userId;
                const liked  = (c.liked_by || []).includes(userId);
                const li = document.createElement('li');
                li.className = 'bp-comment' + (isMine ? ' is-mine' : '');
                li.dataset.id = c.id;
                li.innerHTML = `
                    <span class="bp-comment-avatar" style="background-image:url('${avatarSvg(c.author)}')"></span>
                    <div class="bp-comment-body">
                        <div class="bp-comment-head">
                            <span class="bp-comment-name">${escapeHtml(c.author)}</span>
                            ${isMine ? '<span class="bp-comment-tag you">YOU</span>' : ''}
                            <span class="bp-comment-tag role role-${role.cls}">${role.emoji} ${role.name}</span>
                            <span class="bp-comment-time">${timeAgo(c.created_at)}</span>
                        </div>
                        <div class="bp-comment-text">${escapeHtml(c.text)}</div>
                        <div class="bp-comment-actions">
                            <button type="button" class="bp-comment-action like ${liked ? 'on' : ''}" data-action="like">
                                <svg viewBox="0 0 24 24" fill="${liked ? 'currentColor' : 'none'}" stroke="currentColor" stroke-width="2.2" width="13" height="13"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                                <span>${(c.liked_by || []).length}</span>
                            </button>
                            <span class="bp-comment-sep">·</span>
                            <button type="button" class="bp-comment-action" data-action="reply">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="13" height="13"><polyline points="9 17 4 12 9 7"/><path d="M20 18v-2a4 4 0 0 0-4-4H4"/></svg>
                                Reply
                            </button>
                            ${isMine ? `
                                <span class="bp-comment-sep">·</span>
                                <button type="button" class="bp-comment-action delete" data-action="delete">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="13" height="13"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                    Delete
                                </button>
                            ` : ''}
                        </div>
                    </div>
                `;
                elList.appendChild(li);
            });
        };

        // API helpers ──────────────────────────
        const apiCall = async (data, isGet = false) => {
            try {
                let res;
                if (isGet) {
                    const qs = new URLSearchParams(data).toString();
                    res = await fetch(apiUrl + '?' + qs, { credentials: 'same-origin' });
                } else {
                    res = await fetch(apiUrl, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(data),
                        credentials: 'same-origin',
                    });
                }
                const json = await res.json().catch(() => ({ ok: false, error: 'Bad response' }));
                if (!res.ok && !json.error) json.error = `HTTP ${res.status}`;
                return json;
            } catch (err) {
                return { ok: false, error: err.message || 'Network error' };
            }
        };

        const fetchComments = async () => {
            if (elLoading) elLoading.hidden = false;
            const r = await apiCall({ post: slug }, true);
            if (r.ok) {
                comments = r.items || [];
            } else {
                comments = [];
                showStatus(r.error || 'Failed to load comments.', 'error');
            }
            render();
        };

        const submit = async () => {
            const text = (elInput.value || '').trim();
            const name = (elName?.value || '').trim() || getUserName() || 'Guest';
            if (!text) { elInput.focus(); return; }
            if (text.length > 2000) return;

            if (name) setUserName(name);

            elSubmit.disabled = true;
            const original = elSubmit.innerHTML;
            elSubmit.textContent = 'Posting…';

            const r = await apiCall({
                action:    'create',
                post:      slug,
                text:      text,
                author:    name,
                author_id: userId,
                website:   elHoneypot?.value || '',
            });

            elSubmit.disabled = false;
            elSubmit.innerHTML = original;

            if (r.ok && r.comment) {
                comments.unshift(r.comment);
                elInput.value = '';
                updateCounter();
                render();
                showStatus('Comment posted.', 'success');
            } else if (r.ok && r.spam) {
                // Honeypot triggered — silently drop, pretend success
                elInput.value = '';
                updateCounter();
            } else {
                showStatus(r.error || 'Could not post comment.', 'error');
            }
        };

        // Event wiring ─────────────────────────
        elInput?.addEventListener('input', updateCounter);
        elName?.addEventListener('input', updateComposerAvatar);
        elSubmit?.addEventListener('click', submit);
        elInput?.addEventListener('keydown', (e) => {
            if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
                e.preventDefault();
                submit();
            }
        });

        elList?.addEventListener('click', async (e) => {
            const btn = e.target.closest('[data-action]');
            if (!btn) return;
            const li = btn.closest('.bp-comment');
            const id = li?.dataset.id;
            if (!id) return;
            const action = btn.dataset.action;
            const c = comments.find(x => x.id === id);
            if (!c) return;

            if (action === 'like') {
                btn.disabled = true;
                const r = await apiCall({ action: 'like', post: slug, id, author_id: userId });
                btn.disabled = false;
                if (r.ok && r.comment) {
                    const idx = comments.findIndex(x => x.id === id);
                    if (idx !== -1) comments[idx] = r.comment;
                    render();
                }
                return;
            }
            if (action === 'reply') {
                if (elInput) {
                    const mention = '@' + c.author.replace(/\s+/g, '_') + ' ';
                    if (!elInput.value.startsWith(mention)) {
                        elInput.value = mention + elInput.value;
                    }
                    elInput.focus();
                    elInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    updateCounter();
                }
                return;
            }
            if (action === 'delete') {
                if (c.author_id !== userId) return;
                if (!confirm('Delete this comment?')) return;
                btn.disabled = true;
                const r = await apiCall({ action: 'delete', post: slug, id, author_id: userId });
                btn.disabled = false;
                if (r.ok) {
                    comments = comments.filter(x => x.id !== id);
                    render();
                } else {
                    showStatus(r.error || 'Could not delete.', 'error');
                }
                return;
            }
        });

        // Boot ─────────────────────────────────
        updateCounter();
        fetchComments();
    }
})();
