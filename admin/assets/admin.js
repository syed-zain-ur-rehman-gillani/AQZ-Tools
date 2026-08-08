/* ─────────────────────────────────────────────
   AQZTools — Admin Panel JS
   - Mobile sidebar drawer toggle
   - Tag input → live pills with × removal
   - Flash message dismiss
   ───────────────────────────────────────────── */

(() => {
    /* ── Sidebar drawer (mobile) ───────────── */
    const burger  = document.querySelector('[data-ad-burger]');
    const sidebar = document.querySelector('[data-ad-sidebar]');
    if (burger && sidebar) {
        burger.addEventListener('click', () => sidebar.classList.toggle('open'));
        document.addEventListener('click', (e) => {
            if (!sidebar.contains(e.target) && !burger.contains(e.target)) {
                sidebar.classList.remove('open');
            }
        });
    }

    /* ── Flash dismiss ─────────────────────── */
    document.querySelectorAll('[data-ad-close-flash]').forEach(btn => {
        btn.addEventListener('click', () => btn.closest('.ad-flash')?.remove());
    });

    /* ── Tag input (Keywords, etc.) ────────── */
    document.querySelectorAll('[data-tag-input]').forEach(wrap => {
        const input = wrap.querySelector('input[type="text"]');
        const pills = wrap.querySelector('[data-tag-pills]');
        if (!input || !pills) return;

        const escapeHtml = (s) => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

        const render = () => {
            const tags = input.value
                .split(',')
                .map(t => t.trim())
                .filter(t => t !== '');
            pills.innerHTML = '';
            tags.forEach((t, i) => {
                const pill = document.createElement('span');
                pill.className = 'ad-tag-pill';
                pill.innerHTML = `${escapeHtml(t)} <button type="button" aria-label="Remove ${escapeHtml(t)}" data-remove="${i}">×</button>`;
                pills.appendChild(pill);
            });
        };

        const removeAt = (i) => {
            const tags = input.value
                .split(',')
                .map(t => t.trim())
                .filter(t => t !== '');
            tags.splice(i, 1);
            input.value = tags.join(', ');
            render();
        };

        pills.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-remove]');
            if (!btn) return;
            removeAt(parseInt(btn.dataset.remove, 10));
        });

        input.addEventListener('input', render);
        // Add tag on comma — normalize spaces
        input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                if (!input.value.trim().endsWith(',')) input.value += ', ';
                render();
            }
        });

        // Initial paint
        render();
    });

    /* ── Tag picker (rich autocomplete — post editor) ─────────
       Markup contract (see admin/post-edit.php Tags row):
       <div data-tag-picker data-tag-suggestions='["zakat",...]'>
         <div class="ad-tag-picker-box">
           <div data-tag-pills></div>
           <input class="ad-tag-typer" type="text">
         </div>
         <div data-tag-suggest hidden></div>
         <input type="hidden" name="tags" value="a, b">     ← submitted value
       </div>
    */
    document.querySelectorAll('[data-tag-picker]').forEach(wrap => {
        const box     = wrap.querySelector('.ad-tag-picker-box');
        const pills   = wrap.querySelector('[data-tag-pills]');
        const typer   = wrap.querySelector('.ad-tag-typer');
        const suggest = wrap.querySelector('[data-tag-suggest]');
        const hidden  = wrap.querySelector('input[type="hidden"]');
        if (!box || !pills || !typer || !suggest || !hidden) return;

        const escapeHtml = (s) => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
        const norm = (s) => String(s).toLowerCase().trim();

        // Parse master suggestion list once
        let master = [];
        try { master = JSON.parse(wrap.dataset.tagSuggestions || '[]') || []; } catch (e) { master = []; }
        master = master.filter(t => typeof t === 'string' && t.trim() !== '');

        // Current selected tag array (source of truth = hidden input)
        const read = () => hidden.value.split(',').map(t => t.trim()).filter(t => t !== '');
        const write = (tags) => { hidden.value = tags.join(', '); };

        const renderPills = () => {
            const tags = read();
            pills.innerHTML = '';
            tags.forEach((t, i) => {
                const pill = document.createElement('span');
                pill.className = 'ad-tag-pill';
                pill.innerHTML = `${escapeHtml(t)} <button type="button" aria-label="Remove ${escapeHtml(t)}" data-remove="${i}">×</button>`;
                pills.appendChild(pill);
            });
        };

        const addTag = (raw) => {
            const t = String(raw).trim();
            if (!t) return;
            const tags = read();
            // Case-insensitive dedupe — keep the existing casing if already present
            if (tags.some(x => norm(x) === norm(t))) return;
            tags.push(t);
            write(tags);
            renderPills();
            typer.value = '';
            renderSuggest();
        };

        const removeAt = (i) => {
            const tags = read();
            tags.splice(i, 1);
            write(tags);
            renderPills();
            renderSuggest();
        };

        let activeIdx = -1;
        const renderSuggest = () => {
            const q = norm(typer.value);
            const selected = read().map(norm);
            const matches = master
                .filter(t => norm(t).includes(q) && !selected.includes(norm(t)))
                .slice(0, 8);

            // Build dropdown content
            suggest.innerHTML = '';
            if (q === '' && matches.length === 0) {
                suggest.hidden = true;
                return;
            }
            if (matches.length === 0 && q !== '') {
                const empty = document.createElement('div');
                empty.className = 'ad-tag-suggest-empty';
                empty.textContent = `Press Enter to add new tag "${typer.value.trim()}"`;
                suggest.appendChild(empty);
            } else {
                matches.forEach((t, i) => {
                    const item = document.createElement('div');
                    item.className = 'ad-tag-suggest-item' + (i === activeIdx ? ' active' : '');
                    item.innerHTML = `<span>${escapeHtml(t)}</span><span class="ad-tag-suggest-add">↵ add</span>`;
                    item.addEventListener('mousedown', (e) => { e.preventDefault(); addTag(t); });
                    suggest.appendChild(item);
                });
            }
            suggest.hidden = false;
        };

        // Pill remove
        pills.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-remove]');
            if (!btn) return;
            removeAt(parseInt(btn.dataset.remove, 10));
        });

        // Typer events
        typer.addEventListener('input', () => { activeIdx = -1; renderSuggest(); });
        typer.addEventListener('focus', renderSuggest);
        typer.addEventListener('blur', () => { setTimeout(() => { suggest.hidden = true; }, 120); });

        typer.addEventListener('keydown', (e) => {
            const items = suggest.querySelectorAll('.ad-tag-suggest-item');
            if (e.key === 'Enter') {
                e.preventDefault();
                if (activeIdx >= 0 && items[activeIdx]) {
                    addTag(items[activeIdx].querySelector('span').textContent);
                } else if (typer.value.trim() !== '') {
                    addTag(typer.value);
                }
            } else if (e.key === ',') {
                e.preventDefault();
                if (typer.value.trim() !== '') addTag(typer.value);
            } else if (e.key === 'Backspace' && typer.value === '') {
                const tags = read();
                if (tags.length > 0) removeAt(tags.length - 1);
            } else if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (items.length === 0) return;
                activeIdx = (activeIdx + 1) % items.length;
                renderSuggest();
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (items.length === 0) return;
                activeIdx = (activeIdx - 1 + items.length) % items.length;
                renderSuggest();
            } else if (e.key === 'Escape') {
                suggest.hidden = true;
            }
        });

        // Focus typer when clicking anywhere in the box
        box.addEventListener('click', (e) => {
            if (e.target === typer) return;
            typer.focus();
        });

        // Initial paint
        renderPills();
    });

    /* ── Post picker (Recommended Posts — same shape as tag picker, but
       submits slug while displaying title) ─────── */
    document.querySelectorAll('[data-post-picker]').forEach(wrap => {
        const box     = wrap.querySelector('.ad-tag-picker-box');
        const pills   = wrap.querySelector('[data-tag-pills]');
        const typer   = wrap.querySelector('.ad-tag-typer');
        const suggest = wrap.querySelector('[data-tag-suggest]');
        if (!box || !pills || !typer || !suggest) return;

        const escapeHtml = (s) => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

        let options = [];
        try { options = JSON.parse(wrap.dataset.postOptions || '[]') || []; } catch (e) { options = []; }
        const titleBySlug = Object.fromEntries(options.map(o => [o.slug, o.title]));

        const getSelected = () => Array.from(pills.querySelectorAll('[data-slug]')).map(el => el.dataset.slug);

        const addPost = (slug) => {
            if (!slug || !titleBySlug[slug]) return;
            if (getSelected().includes(slug)) return;
            const pill = document.createElement('span');
            pill.className = 'ad-tag-pill';
            pill.dataset.slug = slug;
            pill.innerHTML =
                escapeHtml(titleBySlug[slug]) +
                ' <button type="button" aria-label="Remove" data-remove>&times;</button>' +
                '<input type="hidden" name="recommended[]" value="' + escapeHtml(slug) + '">';
            pills.appendChild(pill);
            typer.value = '';
            renderSuggest();
        };

        const removePill = (pill) => {
            if (!pill) return;
            pill.remove();
            renderSuggest();
        };

        let activeIdx = -1;
        const renderSuggest = () => {
            const q = typer.value.trim().toLowerCase();
            const selected = new Set(getSelected());
            const matches = options
                .filter(o => !selected.has(o.slug) && (q === '' || o.title.toLowerCase().includes(q)))
                .slice(0, 8);

            suggest.innerHTML = '';
            if (matches.length === 0) {
                if (q === '') { suggest.hidden = true; return; }
                const empty = document.createElement('div');
                empty.className = 'ad-tag-suggest-empty';
                empty.textContent = 'No matching posts.';
                suggest.appendChild(empty);
            } else {
                matches.forEach((o, i) => {
                    const item = document.createElement('div');
                    item.className = 'ad-tag-suggest-item' + (i === activeIdx ? ' active' : '');
                    item.innerHTML = '<span>' + escapeHtml(o.title) + '</span><span class="ad-tag-suggest-add">↵ add</span>';
                    item.dataset.slug = o.slug;
                    item.addEventListener('mousedown', (e) => { e.preventDefault(); addPost(o.slug); });
                    suggest.appendChild(item);
                });
            }
            suggest.hidden = false;
        };

        // Remove pill via × button (delegated)
        pills.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-remove]');
            if (!btn) return;
            removePill(btn.closest('[data-slug]'));
        });

        typer.addEventListener('input', () => { activeIdx = -1; renderSuggest(); });
        typer.addEventListener('focus', renderSuggest);
        typer.addEventListener('blur',  () => { setTimeout(() => { suggest.hidden = true; }, 120); });

        typer.addEventListener('keydown', (e) => {
            const items = suggest.querySelectorAll('.ad-tag-suggest-item');
            if (e.key === 'Enter') {
                e.preventDefault();
                if (activeIdx >= 0 && items[activeIdx]) addPost(items[activeIdx].dataset.slug);
                else if (items.length === 1)            addPost(items[0].dataset.slug);
            } else if (e.key === 'Backspace' && typer.value === '') {
                const last = pills.querySelectorAll('[data-slug]');
                if (last.length) removePill(last[last.length - 1]);
            } else if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (items.length === 0) return;
                activeIdx = (activeIdx + 1) % items.length;
                renderSuggest();
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (items.length === 0) return;
                activeIdx = (activeIdx - 1 + items.length) % items.length;
                renderSuggest();
            } else if (e.key === 'Escape') {
                suggest.hidden = true;
            }
        });

        box.addEventListener('click', (e) => {
            if (e.target === typer) return;
            if (e.target.closest('[data-remove]')) return;
            typer.focus();
        });
    });

    /* ── Auto-slug from title ─────────────── */
    const slugSource = document.querySelector('[data-slug-source]');
    const slugTarget = document.querySelector('[data-slug-target]');
    if (slugSource && slugTarget) {
        const slugify = (s) => String(s)
            .toLowerCase()
            .normalize('NFD').replace(/[̀-ͯ]/g, '')
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '');
        // Track whether the user has manually edited the slug — once they do,
        // stop overwriting it from the title.
        let userTouchedSlug = slugTarget.value !== '';
        slugTarget.addEventListener('input', () => { userTouchedSlug = true; });
        slugSource.addEventListener('input', () => {
            if (userTouchedSlug) return;
            slugTarget.value = slugify(slugSource.value);
        });
    }

    /* ── Category → subcategory cascade ───── */
    const catSel = document.querySelector('[data-cat-select]');
    const subSel = document.querySelector('[data-sub-select]');
    if (catSel && subSel) {
        const refreshSubs = () => {
            const c = catSel.value;
            let firstVisible = null;
            subSel.querySelectorAll('option').forEach(opt => {
                if (!opt.value) {
                    opt.hidden = false;  // keep "— none —"
                    return;
                }
                const matches = opt.dataset.cat === c;
                opt.hidden = !matches;
                if (matches && !firstVisible) firstVisible = opt;
            });
            // If current selection no longer matches the new category, reset
            const cur = subSel.options[subSel.selectedIndex];
            if (cur && cur.hidden) subSel.value = '';
        };
        catSel.addEventListener('change', refreshSubs);
        refreshSubs();
    }

    /* ── FAQ repeater (add/remove rows) ────── */
    const faqList = document.querySelector('[data-faq-list]');
    const faqAdd  = document.querySelector('[data-faq-add]');
    if (faqList && faqAdd) {
        const buildRow = () => {
            const div = document.createElement('div');
            div.className = 'ad-faq-row';
            div.dataset.faqRow = '';
            div.innerHTML = `
                <div class="ad-faq-fields">
                    <input class="ad-form-input" type="text" name="faq_q[]" placeholder="Question">
                    <textarea class="ad-form-input" name="faq_a[]" rows="2" placeholder="Answer"></textarea>
                </div>
                <button type="button" class="ad-faq-remove" data-faq-remove aria-label="Remove FAQ row">×</button>
            `;
            return div;
        };
        faqAdd.addEventListener('click', () => {
            const row = buildRow();
            faqList.appendChild(row);
            row.querySelector('input')?.focus();
        });
        faqList.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-faq-remove]');
            if (!btn) return;
            btn.closest('.ad-faq-row')?.remove();
        });
    }

    /* ── Helper: get CSRF token from any nearby form ────────── */
    const getCsrf = () => document.querySelector('input[name="_csrf"]')?.value || '';

    /* ── Image upload helper (used by cover + section images) ── */
    const uploadImage = async (file) => {
        const fd = new FormData();
        fd.append('file', file);
        fd.append('_csrf', getCsrf());
        const r = await fetch(window.location.pathname.replace(/[^/]*$/, '') + 'upload.php', {
            method: 'POST',
            body: fd,
            credentials: 'same-origin',
        });
        if (!r.ok) throw new Error('Upload failed (HTTP ' + r.status + ')');
        const j = await r.json();
        if (!j.ok) throw new Error(j.error || 'Upload failed');
        return j;  // {ok, url, path}
    };

    /* ── Cover image upload wiring ──────────── */
    const coverBtn   = document.querySelector('[data-cover-upload]');
    const coverFile  = document.querySelector('[data-cover-file]');
    const coverInput = document.querySelector('[data-cover-input]');
    const coverPrev  = document.querySelector('[data-cover-preview]');
    if (coverBtn && coverFile && coverInput) {
        coverBtn.addEventListener('click', () => coverFile.click());
        coverFile.addEventListener('change', async () => {
            const f = coverFile.files?.[0];
            if (!f) return;
            const original = coverBtn.innerHTML;
            coverBtn.disabled = true;
            coverBtn.textContent = 'Uploading…';
            try {
                const j = await uploadImage(f);
                coverInput.value = j.path;       // store relative path
                if (coverPrev) {
                    coverPrev.innerHTML = `<img src="${j.url}" alt="">`;
                }
            } catch (err) {
                alert('Upload error: ' + err.message);
            } finally {
                coverBtn.disabled = false;
                coverBtn.innerHTML = original;
                coverFile.value = '';
            }
        });
    }

    /* ──────────────────────────────────────────
       LIST ITEMS / SECTIONS REPEATER
       ────────────────────────────────────────── */
    const secList = document.querySelector('[data-sec-list]');
    const secAdd  = document.querySelector('[data-sec-add]');
    const secTpl  = document.getElementById('ad-section-template');

    if (secList && secAdd && secTpl) {
        // Re-number the # display badges based on sort order inputs
        const renumber = () => {
            const rows = Array.from(secList.querySelectorAll('[data-sec-row]'));
            // Sort visually by current sort input values
            const ordered = rows.slice().sort((a, b) => {
                const av = parseInt(a.querySelector('[data-sec-sort]')?.value || '0', 10);
                const bv = parseInt(b.querySelector('[data-sec-sort]')?.value || '0', 10);
                return av - bv;
            });
            ordered.forEach((row, idx) => {
                const n = idx + 1;
                const sort = row.querySelector('[data-sec-sort]');
                if (sort) sort.value = String(n);
                const num = row.querySelector('[data-sec-display-num]');
                if (num) num.textContent = String(n);
            });
            // Re-attach in the new order so DOM matches
            ordered.forEach(row => secList.appendChild(row));
        };

        const wireRow = (row) => {
            // Toggle collapse
            row.querySelector('[data-sec-toggle]')?.addEventListener('click', () => {
                row.classList.toggle('collapsed');
            });
            // Delete row
            row.querySelector('[data-sec-del]')?.addEventListener('click', () => {
                if (confirm('Delete this item?')) {
                    row.remove();
                    renumber();
                }
            });
            // Re-number when sort input changes
            row.querySelector('[data-sec-sort]')?.addEventListener('change', renumber);

            // Image upload
            const editBtn  = row.querySelector('[data-sec-image-edit]');
            const fileIn   = row.querySelector('[data-sec-image-file]');
            const hiddenIn = row.querySelector('[data-sec-image-input]');
            const preview  = row.querySelector('[data-sec-preview]');
            if (editBtn && fileIn && hiddenIn) {
                editBtn.addEventListener('click', () => fileIn.click());
                fileIn.addEventListener('change', async () => {
                    const f = fileIn.files?.[0];
                    if (!f) return;
                    editBtn.disabled = true;
                    try {
                        const j = await uploadImage(f);
                        hiddenIn.value = j.path;
                        if (preview) {
                            const editBtnHTML = preview.querySelector('[data-sec-image-edit]')?.outerHTML || '';
                            preview.innerHTML = `<img src="${j.url}" alt="">${editBtnHTML}`;
                            // Re-wire after innerHTML reset
                            const newBtn = preview.querySelector('[data-sec-image-edit]');
                            newBtn?.addEventListener('click', () => fileIn.click());
                        }
                    } catch (err) {
                        alert('Upload error: ' + err.message);
                    } finally {
                        editBtn.disabled = false;
                        fileIn.value = '';
                    }
                });
            }

            // Rich text editor wiring
            const rt = row.querySelector('[data-richtext]');
            if (rt) wireRichText(rt);
        };

        // Wire any pre-existing rows
        secList.querySelectorAll('[data-sec-row]').forEach(wireRow);

        // Add new row
        secAdd.addEventListener('click', () => {
            const clone = secTpl.content.cloneNode(true);
            const row = clone.querySelector('[data-sec-row]');
            // Set sort = max + 1
            const max = Array.from(secList.querySelectorAll('[data-sec-sort]'))
                .map(el => parseInt(el.value || '0', 10))
                .reduce((m, v) => Math.max(m, v), 0);
            row.querySelector('[data-sec-sort]').value = String(max + 1);
            row.querySelector('[data-sec-display-num]').textContent = String(max + 1);
            secList.appendChild(row);
            wireRow(row);
            row.querySelector('input[name="sec_title[]"]')?.focus();
        });

        // Sync rich-text DIV → hidden textarea on form submit
        // (textareas with name="sec_content[]" are what gets POSTed)
        const form = secList.closest('form');
        form?.addEventListener('submit', () => {
            secList.querySelectorAll('[data-richtext]').forEach(rt => {
                const area = rt.querySelector('[data-rt-area]');
                const src  = rt.querySelector('[data-rt-source]');
                if (area && src) src.value = area.innerHTML;
            });
            renumber();  // ensure sort fields reflect final order
        });
    }

    /* ──────────────────────────────────────────
       SUBCATEGORIES REPEATER (categories admin)
       ────────────────────────────────────────── */
    const subList = document.querySelector('[data-sub-list]');
    const subAdd  = document.querySelector('[data-sub-add]');
    const subTpl  = document.getElementById('ad-sub-template');

    if (subList && subAdd && subTpl) {
        const wireSub = (row) => {
            row.querySelector('[data-sub-del]')?.addEventListener('click', (e) => {
                if (e.currentTarget.disabled) return;
                if (confirm('Remove this subcategory?')) row.remove();
            });
            // Auto-fill slug from name when slug is empty
            const nameIn = row.querySelector('input[name="sub_name[]"]');
            const slugIn = row.querySelector('input[name="sub_slug[]"]');
            if (nameIn && slugIn) {
                let touched = slugIn.value.trim() !== '';
                slugIn.addEventListener('input', () => { touched = true; });
                nameIn.addEventListener('input', () => {
                    if (touched) return;
                    slugIn.value = (nameIn.value || '')
                        .toLowerCase()
                        .normalize('NFD').replace(/[̀-ͯ]/g, '')
                        .replace(/[^a-z0-9]+/g, '-')
                        .replace(/^-+|-+$/g, '');
                });
            }
        };

        subList.querySelectorAll('[data-sub-row]').forEach(wireSub);

        subAdd.addEventListener('click', () => {
            const clone = subTpl.content.cloneNode(true);
            const row = clone.querySelector('[data-sub-row]');
            subList.appendChild(row);
            wireSub(row);
            row.querySelector('input[name="sub_name[]"]')?.focus();
        });
    }

    /* ── Lightweight rich-text editor (contenteditable + toolbar) ── */
    function wireRichText(rt) {
        const area = rt.querySelector('[data-rt-area]');
        const src  = rt.querySelector('[data-rt-source]');
        if (!area || !src) return;

        // Initial paint: pull saved HTML from textarea into the contenteditable
        if (src.value && !area.innerHTML.trim()) {
            area.innerHTML = src.value;
        }

        // Sync on every change
        const sync = () => { src.value = area.innerHTML; };
        area.addEventListener('input', sync);
        area.addEventListener('blur', sync);

        // Toolbar buttons use document.execCommand — old API but still
        // universally supported and zero-dep. Good enough for an admin panel.
        rt.querySelectorAll('[data-rt]').forEach(btn => {
            btn.addEventListener('mousedown', (e) => e.preventDefault()); // keep focus
            btn.addEventListener('click', () => {
                const cmd = btn.dataset.rt;
                if (cmd === 'source') {
                    rt.classList.toggle('source-mode');
                    if (rt.classList.contains('source-mode')) {
                        // Show raw HTML
                        src.hidden = false;
                        src.style.display = 'block';
                        area.style.display = 'none';
                        sync();
                    } else {
                        area.innerHTML = src.value;
                        src.hidden = true;
                        src.style.display = '';
                        area.style.display = '';
                    }
                    return;
                }
                if (cmd === 'createLink') {
                    const u = prompt('Link URL:');
                    if (u) document.execCommand('createLink', false, u);
                    sync();
                    return;
                }
                // Support `formatBlock=H3` style commands
                if (cmd.includes('=')) {
                    const [c, v] = cmd.split('=');
                    document.execCommand(c, false, v);
                } else {
                    document.execCommand(cmd, false, null);
                }
                sync();
            });
        });
    }
})();
