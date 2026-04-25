/**
 * Smart Timetable Extractor — Result Page JS
 * Handles: PNG export via html2canvas, toast notifications
 */

(function () {
    'use strict';

    // ── Toast ──
    function showToast(msg, type = 'info') {
        const icons = {
            success: '<svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>',
            error:   '<svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>',
            info:    '<svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
        };
        const t = document.createElement('div');
        t.className = `toast ${type}`;
        t.innerHTML = `${icons[type] || icons.info}<span>${msg}</span>`;
        document.body.appendChild(t);
        setTimeout(() => {
            t.classList.add('hide');
            setTimeout(() => t.remove(), 350);
        }, 5000);
    }

    /**
     * Download timetable as PNG using html2canvas
     */
    window.downloadAsPng = function () {
        const el  = document.getElementById('timetableCapture');
        const btn = document.getElementById('downloadPngBtn');
        const txt = document.getElementById('pngBtnText');

        if (!el) { showToast('Timetable element not found.', 'error'); return; }

        // Loading state
        btn.disabled = true;
        txt.textContent = 'Capturing…';
        btn.classList.add('opacity-70');

        // Temporarily hide no-print elements within the capture zone
        const noPrint = el.querySelectorAll('.no-print');
        noPrint.forEach(n => n.style.display = 'none');

        showToast('Generating PNG image…', 'info');

        html2canvas(el, {
            scale:           2,
            useCORS:         true,
            backgroundColor: '#ffffff',
            logging:         false,
            removeContainer: true,
            onclone: (doc) => {
                // Force Light Theme for PNG
                doc.documentElement.classList.remove('dark');
                
                const cloneEl = doc.getElementById('timetableCapture');
                if (cloneEl) {
                    // Custom well-styled appearance for the PNG Document
                    cloneEl.style.background = '#ffffff';
                    cloneEl.style.borderRadius = '1rem';
                    cloneEl.style.padding = '3rem';
                    cloneEl.style.border = '2px solid #e2e8f0';
                    cloneEl.style.boxShadow = '0 20px 25px -5px rgba(0, 0, 0, 0.05), 0 10px 10px -5px rgba(0, 0, 0, 0.02)';
                    
                    // Prevent table truncation due to overflow-x-auto
                    cloneEl.style.overflow = 'visible';
                    cloneEl.style.width = 'max-content';
                    cloneEl.style.minWidth = '100%';
                }
            }
        }).then(canvas => {
            // Restore hidden elements
            noPrint.forEach(n => n.style.display = '');

            // Convert canvas to Blob to avoid Data URL length limits blocking the filename
            canvas.toBlob(blob => {
                if (!blob) {
                    showToast('Failed to generate image data.', 'error');
                    return;
                }
                const url = URL.createObjectURL(blob);
                const link = document.createElement('a');
                link.download = 'my_timetable_' + new Date().toISOString().slice(0, 10) + '.png';
                link.href = url;
                document.body.appendChild(link);
                link.click();
                
                // Cleanup
                setTimeout(() => {
                    document.body.removeChild(link);
                    URL.revokeObjectURL(url);
                }, 100);

                showToast('PNG downloaded successfully!', 'success');
            }, 'image/png', 1.0);

        }).catch(err => {
            noPrint.forEach(n => n.style.display = '');
            console.error('html2canvas error:', err);
            showToast('Failed to capture image. Try again.', 'error');
        }).finally(() => {
            btn.disabled = false;
            txt.textContent = 'Download as PNG';
            btn.classList.remove('opacity-70');
        });
    };

    // ── Table row entrance animations ──
    const rows = document.querySelectorAll('tbody tr');
    rows.forEach((row, i) => {
        row.style.opacity = '0';
        row.style.transform = 'translateY(10px)';
        row.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
        setTimeout(() => {
            row.style.opacity = '1';
            row.style.transform = 'translateY(0)';
        }, 80 + i * 40);
    });

    // ── Stat cards stagger ──
    const cards = document.querySelectorAll('.grid > div');
    cards.forEach((card, i) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(16px)';
        card.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
        setTimeout(() => {
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, 200 + i * 80);
    });

})();
