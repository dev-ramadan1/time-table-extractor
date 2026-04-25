/**
 * Smart Timetable Extractor — Upload Page JS
 * Handles: drag & drop, file validation, form submission, loading overlay
 */

(function () {
    'use strict';

    // ── DOM refs ──
    const form         = document.getElementById('uploadForm');
    const submitBtn    = document.getElementById('submitBtn');
    const btnText      = document.getElementById('btnText');
    const btnIcon      = document.getElementById('btnIcon');
    const btnSpinner   = document.getElementById('btnSpinner');

    const timetableDrop = document.getElementById('timetableDrop');
    const regDrop        = document.getElementById('regDrop');
    const timetableFile  = document.getElementById('timetableFile');
    const regFile        = document.getElementById('regFile');

    // ── Loading Overlay (inject) ──
    const overlay = document.createElement('div');
    overlay.id = 'loadingOverlay';
    overlay.innerHTML = `
        <div class="spinner-ring"></div>
        <div class="text-center">
            <p class="text-white font-semibold text-base">Analysing your PDFs…</p>
            <p class="text-slate-400 text-sm mt-1" id="overlayStatus">Extracting text from documents</p>
        </div>
    `;
    document.body.appendChild(overlay);

    const overlayStatus = document.getElementById('overlayStatus');
    const statusMessages = [
        'Extracting text from documents…',
        'Identifying course codes…',
        'Matching against timetable…',
        'Building your schedule…',
        'Almost ready…',
    ];
    let statusIdx = 0;
    let statusInterval = null;

    function startOverlay() {
        overlay.classList.add('active');
        statusInterval = setInterval(() => {
            statusIdx = (statusIdx + 1) % statusMessages.length;
            overlayStatus.textContent = statusMessages[statusIdx];
        }, 1800);
    }

    // ── Toast ──
    function showToast(msg, type) {
        type = type || 'info';
        const icons = {
            success: '<svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>',
            error:   '<svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>',
            info:    '<svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
        };
        const t = document.createElement('div');
        t.className = 'toast ' + type;
        t.innerHTML = (icons[type] || icons.info) + '<span>' + msg + '</span>';
        document.body.appendChild(t);
        setTimeout(function() {
            t.classList.add('hide');
            setTimeout(function() { t.remove(); }, 350);
        }, 4500);
    }

    // ── File Validation ──
    function validatePdf(file) {
        if (!file) return 'No file selected.';
        if (file.type !== 'application/pdf' && !file.name.toLowerCase().endsWith('.pdf')) {
            return '"' + file.name + '" is not a PDF file.';
        }
        if (file.size > 10 * 1024 * 1024) {
            return '"' + file.name + '" exceeds the 10 MB size limit.';
        }
        return null;
    }

    // ── Update drop zone UI on file select ──
    function updateDropZone(zoneId, iconId, selectedId, fileNameId, file) {
        var zone     = document.getElementById(zoneId);
        var icon     = document.getElementById(iconId);
        var selected = document.getElementById(selectedId);
        var nameEl   = document.getElementById(fileNameId);

        if (file) {
            icon.classList.add('hidden');
            selected.classList.remove('hidden');
            selected.classList.add('flex');
            nameEl.textContent = file.name.length > 40 ? file.name.substring(0, 37) + '…' : file.name;
            zone.classList.add('border-emerald-500/60', 'bg-emerald-500/5');
            zone.classList.remove('border-white/20');
        } else {
            icon.classList.remove('hidden');
            selected.classList.add('hidden');
            selected.classList.remove('flex');
            zone.classList.remove('border-emerald-500/60', 'bg-emerald-500/5');
            zone.classList.add('border-white/20');
        }
    }

    // ── File input change handlers ──
    timetableFile.addEventListener('change', function () {
        var file = this.files[0];
        var err  = validatePdf(file);
        if (err) { showToast(err, 'error'); this.value = ''; return; }
        updateDropZone('timetableDrop', 'timetableIcon', 'timetableSelected', 'timetableFileName', file);
    });

    regFile.addEventListener('change', function () {
        var file = this.files[0];
        var err  = validatePdf(file);
        if (err) { showToast(err, 'error'); this.value = ''; return; }
        updateDropZone('regDrop', 'regIcon', 'regSelected', 'regFileName', file);
    });

    // ── Drag & Drop ──
    function setupDragDrop(zone, input) {
        zone.addEventListener('dragover', function(e) {
            e.preventDefault();
            zone.classList.add('drag-over');
        });
        zone.addEventListener('dragleave', function(e) {
            if (!zone.contains(e.relatedTarget)) zone.classList.remove('drag-over');
        });
        zone.addEventListener('drop', function(e) {
            e.preventDefault();
            zone.classList.remove('drag-over');
            var file = e.dataTransfer.files[0];
            if (!file) return;
            var err = validatePdf(file);
            if (err) { showToast(err, 'error'); return; }

            // Transfer file to hidden input via DataTransfer
            var dt = new DataTransfer();
            dt.items.add(file);
            input.files = dt.files;
            input.dispatchEvent(new Event('change'));
        });
    }

    setupDragDrop(timetableDrop, timetableFile);
    setupDragDrop(regDrop, regFile);

    // ── Form Submit ──
    form.addEventListener('submit', function (e) {
        var ttFile   = timetableFile.files[0];
        var regFile_ = regFile.files[0];

        if (!ttFile || !regFile_) {
            e.preventDefault();
            showToast('Please select both PDF files before continuing.', 'error');
            return;
        }

        // Final client-side validation
        var err1 = validatePdf(ttFile);
        var err2 = validatePdf(regFile_);
        if (err1) { e.preventDefault(); showToast(err1, 'error'); return; }
        if (err2) { e.preventDefault(); showToast(err2, 'error'); return; }

        // Show loading state
        btnText.textContent = 'Processing…';
        btnIcon.classList.add('hidden');
        btnSpinner.classList.remove('hidden');
        submitBtn.disabled = true;
        startOverlay();
    });

})();
