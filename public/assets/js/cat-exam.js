(function () {
    'use strict';

    const app = document.getElementById('catApp');
    if (!app) {
        return;
    }

    const saveUrl = app.dataset.saveUrl;
    const syncUrl = app.dataset.syncUrl;
    const submitUrl = app.dataset.submitUrl;

    let remainingSeconds = Math.max(0, parseInt(app.dataset.remainingSeconds || '0', 10) || 0);
    let deadlineMs = Date.now() + remainingSeconds * 1000;
    let lastSyncAt = Date.now();
    let currentIndex = 0;
    let isSubmitting = false;
    let saveChain = Promise.resolve();

    function setRemainingSeconds(sec) {
        remainingSeconds = Math.max(0, parseInt(sec || '0', 10) || 0);
        deadlineMs = Date.now() + remainingSeconds * 1000;
    }

    const cards = Array.from(document.querySelectorAll('.question-card'));
    const navButtons = Array.from(document.querySelectorAll('.cat-nav-btn'));
    const timerEl = document.getElementById('countdownTimer');
    const statusEl = document.getElementById('autosaveStatus');

    function getCookieValue(name) {
        const prefix = `${name}=`;
        const parts = document.cookie.split(';');
        for (const rawPart of parts) {
            const part = rawPart.trim();
            if (part.startsWith(prefix)) {
                return decodeURIComponent(part.slice(prefix.length));
            }
        }
        return '';
    }

    function getCsrfToken() {
        const cookieToken = getCookieValue('csrf_cookie_name');
        if (cookieToken) {
            return cookieToken;
        }
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function getCsrfHeader() {
        const meta = document.querySelector('meta[name="csrf-header"]');
        return meta ? meta.getAttribute('content') : 'X-CSRF-TOKEN';
    }

    function updateCsrfToken(newHash) {
        if (!newHash) {
            return;
        }
        const meta = document.querySelector('meta[name="csrf-token"]');
        if (meta) {
            meta.setAttribute('content', newHash);
        }
    }

    function formatDuration(totalSeconds) {
        const safe = Math.max(0, totalSeconds);
        const hrs = String(Math.floor(safe / 3600)).padStart(2, '0');
        const mins = String(Math.floor((safe % 3600) / 60)).padStart(2, '0');
        const secs = String(safe % 60).padStart(2, '0');
        return `${hrs}:${mins}:${secs}`;
    }

    function renderTimer() {
        timerEl.textContent = formatDuration(remainingSeconds);
        timerEl.classList.toggle('text-danger', remainingSeconds <= 300);
    }

    function showQuestion(index) {
        if (index < 0 || index >= cards.length) {
            return;
        }

        cards.forEach((card, i) => {
            card.classList.toggle('d-none', i !== index);
        });
        navButtons.forEach((btn, i) => {
            btn.classList.toggle('active-question', i === index);
        });
        currentIndex = index;
    }

    function updatePaletteState(index, isAnswered, isDoubtful) {
        const btn = navButtons[index];
        if (!btn) {
            return;
        }
        btn.classList.remove('btn-outline-secondary', 'btn-success', 'btn-warning', 'text-dark');

        if (isDoubtful) {
            btn.classList.add('btn-warning', 'text-dark');
        } else if (isAnswered) {
            btn.classList.add('btn-success');
        } else {
            btn.classList.add('btn-outline-secondary');
        }
    }

    function saveQuestionState(questionId, index) {
        const checkedRadio = document.querySelector(`input[name="question_${questionId}"]:checked`);
        const doubtfulBox = document.getElementById(`doubtful_${questionId}`);

        const selectedOptionId = checkedRadio ? checkedRadio.value : '';
        const isDoubtful = doubtfulBox && doubtfulBox.checked ? '1' : '0';

        updatePaletteState(index, selectedOptionId !== '', isDoubtful === '1');
        statusEl.textContent = 'Menyimpan jawaban...';
        statusEl.className = 'text-primary small';

        const body = new URLSearchParams({
            question_id: String(questionId),
            selected_option_id: selectedOptionId,
            is_doubtful: isDoubtful,
        });

        saveChain = saveChain.then(async () => {
            try {
                const response = await fetch(saveUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                        'X-Requested-With': 'XMLHttpRequest',
                        [getCsrfHeader()]: getCsrfToken(),
                    },
                    body: body.toString(),
                });

                const data = await response.json();
                updateCsrfToken(data.csrf_hash);

                if (data.status === 'expired' && data.redirect_url) {
                    window.location.href = data.redirect_url;
                    return;
                }

                if (response.ok && data.status === 'ok') {
                    setRemainingSeconds(data.remaining_seconds);
                    lastSyncAt = Date.now();
                    renderTimer();
                    statusEl.textContent = `Tersimpan otomatis pukul ${data.saved_at}`;
                    statusEl.className = 'text-success small';
                } else {
                    statusEl.textContent = data.message || 'Gagal menyimpan jawaban.';
                    statusEl.className = 'text-danger small';
                }
            } catch (err) {
                statusEl.textContent = 'Koneksi terganggu. Jawaban akan dicoba simpan ulang.';
                statusEl.className = 'text-danger small';
            }
        });

        return saveChain;
    }

    async function syncTimeWithServer() {
        if (isSubmitting) {
            return;
        }
        try {
            const response = await fetch(syncUrl, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });
            const data = await response.json();

            if (data.status === 'expired' && data.redirect_url) {
                window.location.href = data.redirect_url;
                return;
            }
            if (response.ok && data.status === 'ok') {
                setRemainingSeconds(data.remaining_seconds);
                lastSyncAt = Date.now();
                renderTimer();
            }
        } catch (err) {
            // Abaikan error jaringan sementara; timer lokal tetap berjalan
        }
    }

    async function submitExam(reason) {
        if (isSubmitting) {
            return;
        }
        isSubmitting = true;
        statusEl.textContent = 'Mengumpulkan jawaban dan menghitung skor...';
        statusEl.className = 'text-primary small';

        // Pastikan seluruh auto-save yang tertunda selesai terlebih dahulu
        await saveChain;

        const body = new URLSearchParams({ reason });

        try {
            const response = await fetch(submitUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                    'X-Requested-With': 'XMLHttpRequest',
                    [getCsrfHeader()]: getCsrfToken(),
                },
                body: body.toString(),
            });

            const data = await response.json();
            updateCsrfToken(data.csrf_hash);

            if (response.ok && data.redirect_url) {
                window.location.href = data.redirect_url;
                return;
            }

            isSubmitting = false;
            statusEl.textContent = data.message || 'Gagal mengumpulkan jawaban.';
            statusEl.className = 'text-danger small';
            if (window.CpnsUI) {
                window.CpnsUI.alert({
                    title: 'Pengumpulan Belum Berhasil',
                    message: data.message || 'Gagal mengumpulkan jawaban. Silakan muat ulang halaman lalu klik Selesai Ujian.',
                    variant: 'warning',
                });
            }
        } catch (err) {
            isSubmitting = false;
            statusEl.textContent = 'Gagal mengirim jawaban.';
            statusEl.className = 'text-danger small';
            if (window.CpnsUI) {
                window.CpnsUI.alert({
                    title: 'Koneksi Terputus',
                    message: 'Gagal mengirim jawaban. Periksa koneksi Anda lalu coba lagi.',
                    variant: 'danger',
                });
            }
        }
    }

    // Event bindings: navigasi nomor soal
    navButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            showQuestion(parseInt(btn.dataset.targetIndex, 10));
        });
    });

    document.querySelectorAll('.btn-prev').forEach((btn) => {
        btn.addEventListener('click', () => showQuestion(currentIndex - 1));
    });

    document.querySelectorAll('.btn-next').forEach((btn) => {
        btn.addEventListener('click', () => showQuestion(currentIndex + 1));
    });

    // Auto-save saat klik opsi jawaban atau checkbox ragu-ragu
    document.querySelectorAll('.option-radio').forEach((radio) => {
        radio.addEventListener('change', () => {
            saveQuestionState(radio.dataset.questionId, parseInt(radio.dataset.index, 10));
        });
    });

    document.querySelectorAll('.doubtful-checkbox').forEach((box) => {
        box.addEventListener('change', () => {
            saveQuestionState(box.dataset.questionId, parseInt(box.dataset.index, 10));
        });
    });

    // Tombol selesai ujian
    const confirmAndSubmit = async () => {
        if (window.CpnsUI) {
            const ok = await window.CpnsUI.confirm({
                title: 'Kumpulkan & Selesaikan Ujian?',
                message: 'Pastikan seluruh jawaban sudah sesuai. Setelah dikumpulkan, skor dan pembahasan akan langsung ditampilkan.',
                confirmText: 'Ya, Selesai & Kumpulkan',
                cancelText: 'Periksa Lagi',
                variant: 'success',
                icon: 'bi-check2-circle',
            });
            if (ok) {
                submitExam('completed');
            }
            return;
        }
        submitExam('completed');
    };

    const btnFinish = document.getElementById('btnFinishExam');
    if (btnFinish) {
        btnFinish.addEventListener('click', confirmAndSubmit);
    }
    document.querySelectorAll('.btn-finish-trigger').forEach((btn) => {
        btn.addEventListener('click', confirmAndSubmit);
    });

    // Jalankan countdown berbasis patokan Date.now() agar kebal throttling tab background & sinkronisasi ke server
    const refreshRemainingFromClock = () => {
        remainingSeconds = Math.max(0, Math.ceil((deadlineMs - Date.now()) / 1000));
        renderTimer();
        if (remainingSeconds <= 0) {
            clearInterval(countdownInterval);
            submitExam('expired');
            return false;
        }
        return true;
    };

    renderTimer();
    const countdownInterval = setInterval(() => {
        refreshRemainingFromClock();
    }, 1000);

    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            if (refreshRemainingFromClock() && Date.now() - lastSyncAt >= 2000) {
                syncTimeWithServer();
            }
        }
    });

    window.addEventListener('focus', () => {
        if (refreshRemainingFromClock() && Date.now() - lastSyncAt >= 2000) {
            syncTimeWithServer();
        }
    });

    setInterval(syncTimeWithServer, 30000);
})();
