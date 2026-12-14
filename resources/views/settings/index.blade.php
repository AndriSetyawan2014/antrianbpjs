@extends('layouts.admin')

@section('page_title')
    <i class="fas fa-cogs me-2 text-primary"></i>Pengaturan Sistem
@endsection

@section('page_subtitle')
    Kelola sinkronisasi, cache, queue, dan VClaim
@endsection

@section('content')

{{-- Flash Messages akan di-include otomatis dari layout --}}

<div class="row">
    <div class="col-md-6">
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white border-bottom-0 pt-4 pb-0">
                <h5 class="card-title font-weight-bold"><i class="fas fa-sync-alt me-2 text-primary"></i> Sinkronisasi BPJS</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <div class="fw-semibold text-dark mb-1" style="font-size: 0.9rem;">
                        <i class="fas fa-cloud-download-alt me-1 text-primary"></i> Tarik Data SIRSTQL &amp; Sinkronisasi (Semua Cabang)
                    </div>
                    <p class="text-muted small mb-2">Menarik data pending dari server SIMRS/SIRSTQL untuk seluruh cabang (QLJ, QLKP, QLTMG) lalu memasukkannya ke antrian pengiriman BPJS.</p>
                    <div class="row g-2">
                        <div class="col-sm-6">
                            <button type="button"
                                class="btn btn-primary w-100 text-start py-2 px-3 shadow-sm btn-sync-all"
                                data-endpoint="{{ url('api/kodebooking-all-ql') }}"
                                data-title="Tarik &amp; Sinkron Kode Booking?"
                                data-desc="Sistem akan menarik data Kode Booking pending (hari ini s/d besok) dari SIRSTQL untuk semua cabang (QLJ, QLKP, QLTMG) dan memasukkannya ke queue.">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-calendar-check fa-lg me-2"></i>
                                    <div>
                                        <div class="fw-bold" style="font-size: 0.85rem; line-height: 1.2;">Kode Booking All QL</div>
                                        <div style="font-size: 0.72rem; opacity: 0.9;">Hari ini s/d Besok</div>
                                    </div>
                                </div>
                            </button>
                        </div>
                        <div class="col-sm-6">
                            <button type="button"
                                class="btn btn-info text-white w-100 text-start py-2 px-3 shadow-sm btn-sync-all"
                                data-endpoint="{{ url('api/taskid-all-ql') }}"
                                data-title="Tarik &amp; Sinkron Task ID?"
                                data-desc="Sistem akan menarik data Task ID pending (7 hari terakhir) dari SIRSTQL untuk semua cabang (QLJ, QLKP, QLTMG) dan memasukkannya ke queue.">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-tasks fa-lg me-2"></i>
                                    <div>
                                        <div class="fw-bold" style="font-size: 0.85rem; line-height: 1.2;">Task ID All QL</div>
                                        <div style="font-size: 0.72rem; opacity: 0.9;">7 Hari Terakhir</div>
                                    </div>
                                </div>
                            </button>
                        </div>
                    </div>
                </div>

                <hr class="my-3">

                <div>
                    <div class="fw-semibold text-dark mb-1" style="font-size: 0.9rem;">
                        <i class="fas fa-paper-plane me-1 text-secondary"></i> Kirim Ulang Task ID Lokal per Cabang
                    </div>
                    <p class="text-muted small mb-2">Mengirim ulang data Task ID yang sudah ada di database lokal (7 hari terakhir) berstatus error / tertunda tanpa menarik ulang dari SIRSTQL.</p>

                    <div class="d-grid gap-2">
                        <button type="button" class="btn btn-outline-primary btn-sync-taskid" data-urlql="QLJ">
                            <i class="fas fa-paper-plane me-2"></i> Kirim Ulang Task ID (Yogyakarta)
                        </button>
                        <button type="button" class="btn btn-outline-success btn-sync-taskid" data-urlql="QLKP">
                            <i class="fas fa-paper-plane me-2"></i> Kirim Ulang Task ID (Kulon Progo)
                        </button>
                        <button type="button" class="btn btn-outline-info btn-sync-taskid" data-urlql="QLTMG">
                            <i class="fas fa-paper-plane me-2"></i> Kirim Ulang Task ID (Temanggung)
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white border-bottom-0 pt-4 pb-0">
                <h5 class="card-title font-weight-bold"><i class="fas fa-broom me-2 text-warning"></i> Manajemen Cache</h5>
            </div>
            <div class="card-body">
                <p class="text-muted">Gunakan fitur ini jika Anda baru saja melakukan perubahan kode (terutama tampilan/View) namun tidak muncul di halaman aplikasi (tersangkut di memori cache server).</p>

                <form id="formClearCache" action="{{ route('settings.clear-cache') }}" method="POST" class="mb-3">
                    @csrf
                    <button type="submit" class="btn btn-danger btn-lg shadow-sm w-100">
                        <i class="fas fa-trash-alt me-2"></i> Bersihkan Semua Cache
                    </button>
                </form>

                <form id="formMigrate" action="{{ route('settings.migrate') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-warning btn-lg shadow-sm w-100 text-dark">
                        <i class="fas fa-database me-2"></i> Jalankan Migrasi Database
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white border-bottom-0 pt-4 pb-0 d-flex justify-content-between align-items-center">
                <h5 class="card-title font-weight-bold mb-0"><i class="fas fa-server me-2 text-primary"></i> Background Queue</h5>
                <span class="badge bg-secondary" id="queueWorkerBadge">
                    <i class="fas fa-spinner fa-spin me-1"></i> Memeriksa…
                </span>
            </div>
            <div class="card-body">
                <p class="text-muted mb-3">Kelola worker pengiriman Task ID / Kode Booking ke BPJS tanpa timeout dashboard.</p>

                <div class="alert alert-info py-2 mb-3" id="queueStatusBox" role="status">
                    <i class="fas fa-spinner fa-spin me-1"></i> Memeriksa status queue…
                </div>

                {{-- Ringkasan Kondisi Antrian --}}
                <div class="row g-2 mb-3" id="queueMetricsGrid">
                    <div class="col-6">
                        <div class="p-2 rounded border bg-light">
                            <div class="text-muted" style="font-size: 0.72rem;">Antrian Job (Menunggu / Proses)</div>
                            <div class="fw-bold fs-6" id="qMetricJobs">-</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-2 rounded border bg-light">
                            <div class="text-muted" style="font-size: 0.72rem;">Estimasi Data Diproses</div>
                            <div class="fw-bold fs-6" id="qMetricRecords">-</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-2 rounded border bg-light">
                            <div class="text-muted" style="font-size: 0.72rem;">Job Gagal (failed_jobs)</div>
                            <div class="fw-bold fs-6" id="qMetricFailed">-</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-2 rounded border bg-light">
                            <div class="text-muted" style="font-size: 0.72rem;">Driver &amp; Waktu Server</div>
                            <div class="fw-semibold" style="font-size: 0.82rem;" id="qMetricMeta">-</div>
                        </div>
                    </div>
                </div>

                {{-- Detail Tambahan (Per Queue, Worker PID, Job Tertua, Error) --}}
                <div id="queueExtraDetails" class="mb-3 small" style="display: none;"></div>

                <div class="d-grid gap-2">
                    <div class="row g-2">
                        <div class="col-6">
                            <button type="button" class="btn btn-outline-primary w-100" id="btnQueueStart">
                                <i class="fas fa-play me-1"></i> Start Worker
                            </button>
                        </div>
                        <div class="col-6">
                            <button type="button" class="btn btn-outline-secondary w-100" id="btnQueueStop">
                                <i class="fas fa-stop me-1"></i> Stop Worker
                            </button>
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <button type="button" class="btn btn-outline-danger w-100" id="btnQueueClear">
                                <i class="fas fa-trash me-1"></i> Clear Queue
                            </button>
                        </div>
                        <div class="col-6">
                            <button type="button" class="btn btn-outline-dark w-100" id="btnQueueRefresh">
                                <i class="fas fa-sync-alt me-1"></i> Refresh Status
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white border-bottom-0 pt-4 pb-0">
                <h5 class="card-title font-weight-bold"><i class="fas fa-hospital-user me-2 text-success"></i> VClaim Harian</h5>
            </div>
            <div class="card-body">
                <p class="text-muted">Sinkronisasi kunjungan Rawat Jalan hari ini untuk semua cabang, atau buka halaman monitoring.</p>
                <div class="d-grid gap-2">
                    <a href="{{ route('vclaim.kunjungan.jalan') }}" class="btn btn-outline-success">
                        <i class="fas fa-list me-2"></i> Buka Monitoring Kunjungan
                    </a>
                    <a href="{{ route('vclaim.rekap.kunjungan.jalan') }}" class="btn btn-outline-primary">
                        <i class="fas fa-chart-bar me-2"></i> Buka Rekap Bulanan
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function() {
    // Konfirmasi clear-cache via SweetAlert
    $('#formClearCache').on('submit', function(e) {
        e.preventDefault();
        const form = this;
        Swal.fire({
            title: 'Bersihkan cache?',
            text: 'Seluruh cache sistem akan dibersihkan.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, bersihkan',
            cancelButtonText: 'Batal'
        }).then((r) => { if (r.isConfirmed) form.submit(); });
    });

    // Konfirmasi migrate via SweetAlert
    $('#formMigrate').on('submit', function(e) {
        e.preventDefault();
        const form = this;
        Swal.fire({
            title: 'Jalankan Migrasi Database?',
            text: 'Ini akan membuat tabel baru atau mengubah struktur database (aman untuk tabel yang sudah ada).',
            icon: 'info',
            showCancelButton: true,
            confirmButtonText: 'Ya, jalankan',
            cancelButtonText: 'Batal'
        }).then((r) => { if (r.isConfirmed) {
            Swal.fire({ title: 'Memproses Migrasi…', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
            form.submit();
        }});
    });

    // ── Queue management ──
    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }
    function queueToast(msg, type) {
        if (window.showGlobalToast) window.showGlobalToast(msg, type);
    }
    function refreshQueueStatus() {
        const box = $('#queueStatusBox');
        const badge = $('#queueWorkerBadge');
        const extra = $('#queueExtraDetails');
        box.removeClass('alert-success alert-warning alert-danger').addClass('alert-info')
           .html('<i class="fas fa-spinner fa-spin me-1"></i> Memeriksa status queue…');
        badge.removeClass('bg-success bg-danger bg-warning').addClass('bg-secondary')
             .html('<i class="fas fa-spinner fa-spin me-1"></i> Memeriksa…');

        $.get('{{ url("api/queue-status") }}')
            .done(function(res) {
                const d = res?.data || {};
                const worker = d.worker || {};
                const isRunning = Boolean(worker.running ?? res?.response?.worker_running);
                const workerCount = Number(worker.count ?? res?.response?.worker_count ?? 0);
                const total = Number(d.total_antrean ?? res?.response?.pending ?? 0);
                const waiting = Number(d.menunggu ?? res?.response?.waiting ?? total);
                const processing = Number(d.sedang_diproses ?? res?.response?.processing ?? 0);
                const failed = Number(d.total_gagal ?? res?.response?.failed ?? 0);
                const totalRecords = Number(d.total_data_diproses ?? 0);
                const driver = d.queue_driver || 'database';
                const serverTime = d.server_time || '-';
                const oldestJob = d.oldest_job_at || null;
                const details = Array.isArray(d.detail) ? d.detail : [];
                const processes = Array.isArray(worker.processes) ? worker.processes : [];
                const recentFailed = Array.isArray(d.recent_failed) ? d.recent_failed : [];

                // 1. Badge Worker
                if (isRunning) {
                    badge.removeClass('bg-secondary bg-danger bg-warning').addClass('bg-success')
                         .html(`<i class="fas fa-circle me-1"></i> Worker Berjalan (${workerCount})`);
                } else {
                    badge.removeClass('bg-secondary bg-success bg-warning').addClass('bg-danger')
                         .html('<i class="fas fa-stop-circle me-1"></i> Worker Berhenti');
                }

                // 2. Banner Kondisi Utama
                let alertClass = 'alert-success';
                let statusHtml = '';
                if (total > 0 && !isRunning) {
                    alertClass = 'alert-danger';
                    statusHtml = `<i class="fas fa-exclamation-triangle me-1"></i> <strong>Ada ${total} antrian</strong> tetapi <strong>worker sedang tidak berjalan</strong>. Klik <em>Start Worker</em> untuk memproses.`;
                } else if (total > 0 && isRunning) {
                    alertClass = 'alert-warning';
                    statusHtml = `<i class="fas fa-cog fa-spin me-1"></i> <strong>Worker aktif</strong> sedang memproses <strong>${total} job</strong> (${processing} diproses, ${waiting} menunggu).`;
                } else if (isRunning) {
                    alertClass = 'alert-success';
                    statusHtml = `<i class="fas fa-check-circle me-1"></i> <strong>Worker berjalan</strong> dan siap menerima antrian. Tidak ada antrian tertunda.`;
                } else {
                    alertClass = 'alert-secondary';
                    statusHtml = `<i class="fas fa-pause-circle me-1"></i> <strong>Tidak ada antrian</strong>, dan worker saat ini dalam kondisi berhenti.`;
                }
                box.removeClass('alert-info alert-success alert-warning alert-danger alert-secondary')
                   .addClass(alertClass)
                   .html(statusHtml);

                // 3. Metrics Grid
                $('#qMetricJobs').html(
                    total > 0
                        ? `<span class="text-primary">${total}</span> <small class="text-muted fw-normal">(${waiting} tunggu / ${processing} proses)</small>`
                        : `<span class="text-success">0</span> <small class="text-muted fw-normal">(Kosong)</small>`
                );
                $('#qMetricRecords').html(
                    totalRecords > 0
                        ? `<span class="text-dark">${totalRecords.toLocaleString('id-ID')}</span> <small class="text-muted fw-normal">record</small>`
                        : `<span class="text-muted">0 record</span>`
                );
                $('#qMetricFailed').html(
                    failed > 0
                        ? `<span class="text-danger">${failed}</span> <small class="text-muted fw-normal">job gagal</small>`
                        : `<span class="text-success">0</span>`
                );
                $('#qMetricMeta').html(
                    `<span>${escapeHtml(driver)}</span> <span class="text-muted fw-normal">(${escapeHtml(worker.os || '-')})</span><br><small class="text-muted fw-normal">${escapeHtml(serverTime)}</small>`
                );

                // 4. Detail Lainnya
                let extraHtml = '';
                if (oldestJob) {
                    extraHtml += `<div class="mb-2 text-muted"><i class="far fa-clock me-1"></i> Job tertua di antrian: <strong>${escapeHtml(oldestJob)}</strong></div>`;
                }

                if (details.length > 0) {
                    extraHtml += `
                        <div class="mb-2">
                            <div class="fw-semibold text-dark mb-1"><i class="fas fa-layer-group me-1 text-primary"></i> Rincian per Queue:</div>
                            <table class="table table-sm table-bordered mb-0 bg-white">
                                <thead class="table-light">
                                    <tr>
                                        <th>Nama Queue</th>
                                        <th class="text-end">Menunggu</th>
                                        <th class="text-end">Diproses</th>
                                        <th class="text-end">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${details.map(item => `
                                        <tr>
                                            <td><code>${escapeHtml(item.queue)}</code></td>
                                            <td class="text-end">${Number(item.waiting ?? 0)}</td>
                                            <td class="text-end">${Number(item.processing ?? 0)}</td>
                                            <td class="text-end fw-bold">${Number(item.total ?? 0)}</td>
                                        </tr>
                                    `).join('')}
                                </tbody>
                            </table>
                        </div>`;
                }

                if (processes.length > 0) {
                    extraHtml += `
                        <div class="mb-2">
                            <div class="fw-semibold text-dark mb-1"><i class="fas fa-microchip me-1 text-success"></i> Proses Worker Aktif:</div>
                            <ul class="list-group list-group-flush border rounded">
                                ${processes.map(p => `
                                    <li class="list-group-item py-1 px-2">
                                        <span class="badge bg-success me-1">PID ${escapeHtml(p.pid)}</span>
                                        ${p.uptime && p.uptime !== '-' ? `<span class="badge bg-light text-dark border me-1">Uptime ${escapeHtml(p.uptime)}</span>` : ''}
                                        <code class="text-muted" style="font-size: 0.72rem; word-break: break-all;">${escapeHtml(p.command)}</code>
                                    </li>
                                `).join('')}
                            </ul>
                        </div>`;
                }

                if (recentFailed.length > 0) {
                    extraHtml += `
                        <div>
                            <div class="fw-semibold text-danger mb-1"><i class="fas fa-bug me-1"></i> Job Gagal Terbaru (${recentFailed.length}):</div>
                            <ul class="list-group list-group-flush border border-danger-subtle rounded">
                                ${recentFailed.map(f => `
                                    <li class="list-group-item py-1 px-2">
                                        <div><span class="badge bg-danger me-1">#${escapeHtml(f.id)}</span> <code>${escapeHtml(f.queue)}</code> <small class="text-muted">${escapeHtml(f.failed_at)}</small></div>
                                        <div class="text-danger" style="font-size: 0.72rem; word-break: break-word;">${escapeHtml(f.error)}</div>
                                    </li>
                                `).join('')}
                            </ul>
                        </div>`;
                }

                if (extraHtml !== '') {
                    extra.html(extraHtml).show();
                } else {
                    extra.hide().empty();
                }
            })
            .fail(function() {
                badge.removeClass('bg-secondary bg-success').addClass('bg-danger')
                     .html('<i class="fas fa-times-circle me-1"></i> Error');
                box.removeClass('alert-info').addClass('alert-warning')
                   .html('<i class="fas fa-exclamation-triangle me-1"></i> Gagal memuat status queue.');
            });
    }
    function hitQueue(url, okMsg) {
        Swal.fire({ title: 'Memproses…', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
        $.get(url)
            .done(function(res) {
                const msg = res?.message || res?.metadata?.message || okMsg;
                Swal.fire({ icon: 'success', title: 'Berhasil', text: msg }).then(() => {
                    setTimeout(refreshQueueStatus, 600);
                });
                queueToast(msg, 'success');
            })
            .fail(function() {
                Swal.fire({ icon: 'error', title: 'Gagal', text: 'Gagal menghubungi endpoint queue.' });
                queueToast('Gagal menghubungi endpoint queue.', 'error');
            });
    }
    $('#btnQueueRefresh').on('click', refreshQueueStatus);
    $('#btnQueueStart').on('click', () => hitQueue('{{ url("api/queue-work-start") }}', 'Worker dijalankan.'));
    $('#btnQueueStop').on('click', () => hitQueue('{{ url("api/queue-work-stop") }}', 'Worker dihentikan.'));
    $('#btnQueueClear').on('click', function() {
        Swal.fire({
            title: 'Clear queue?',
            text: 'Seluruh job tertunda akan dihapus dan tidak dikirim ke BPJS.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, hapus',
            cancelButtonText: 'Batal'
        }).then((r) => { if (r.isConfirmed) hitQueue('{{ url("api/queue-clear") }}', 'Queue dibersihkan.'); });
    });
    refreshQueueStatus();
    setInterval(refreshQueueStatus, 15000);

    $('.btn-sync-all').on('click', function() {
        const endpoint = $(this).data('endpoint');
        const title = $(this).data('title') || 'Konfirmasi Sinkronisasi Semua Cabang';
        const desc = $(this).data('desc') || 'Sistem akan menarik data dari SIRSTQL untuk semua cabang dan memasukkannya ke queue.';

        Swal.fire({
            title: title,
            text: desc,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#0d6efd',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Jalankan!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Menarik & Menyinkronkan Data…',
                    html: 'Sedang mengambil data dari SIRSTQL semua cabang dan menyiapkan antrian queue.<br><br><b>Mohon tunggu, jangan tutup halaman ini.</b>',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    didOpen: () => { Swal.showLoading(); }
                });

                $.ajax({
                    url: endpoint,
                    type: 'GET',
                    timeout: 1200000,
                    success: function(res) {
                        const msg = res?.metadata?.message || 'Sinkronisasi semua cabang selesai diproses.';
                        const branches = res?.response?.branches || null;
                        let detailHtml = `<p class="mb-2">${escapeHtml(msg)}</p>`;
                        let hasError = false;
                        if (branches && typeof branches === 'object') {
                            detailHtml += '<div class="text-start small border rounded p-2 bg-light">';
                            Object.keys(branches).forEach(ql => {
                                const b = branches[ql] || {};
                                const ok = Number(b.code) >= 200 && Number(b.code) < 300;
                                if (!ok) hasError = true;
                                detailHtml += `<div class="mb-1"><span class="badge ${ok ? 'bg-success' : 'bg-danger'} me-1">${escapeHtml(ql)}</span> ${escapeHtml(b.message || 'Diproses')}</div>`;
                            });
                            detailHtml += '</div>';
                        }
                        Swal.fire({
                            icon: hasError ? 'warning' : 'success',
                            title: hasError ? 'Selesai dengan Catatan' : 'Proses Selesai!',
                            html: detailHtml,
                            confirmButtonText: 'OK'
                        }).then(refreshQueueStatus);
                        queueToast(msg, hasError ? 'warning' : 'success');
                    },
                    error: function(xhr, status) {
                        const errMsg = status === 'timeout'
                            ? 'Waktu tunggu request habis (timeout). Proses sinkronisasi di server mungkin masih berjalan, silakan cek status queue secara berkala.'
                            : (xhr?.responseJSON?.metadata?.message || xhr?.responseJSON?.message || 'Gagal menghubungi server atau terjadi error saat memproses data.');
                        Swal.fire({
                            icon: 'error',
                            title: 'Terjadi Kesalahan',
                            text: errMsg,
                            confirmButtonText: 'Tutup'
                        });
                        queueToast(errMsg, 'error');
                    }
                });
            }
        });
    });

    $('.btn-sync-taskid').on('click', function() {
        var urlQL = $(this).data('urlql');

        Swal.fire({
            title: 'Konfirmasi Sinkronisasi',
            text: "Anda yakin ingin memproses ulang seluruh data Task ID yang tertunda (H-7 hingga hari ini) untuk cabang ini?",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Ya, Proses Sekarang!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Memproses Data...',
                    html: 'Sistem sedang mensinkronisasi data dengan server BPJS.<br><br><b>Mohon jangan tutup halaman ini.</b>',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    didOpen: () => { Swal.showLoading(); }
                });

                $.ajax({
                    url: '{{ url("api/run-taskid-ql") }}?urlQL=' + urlQL,
                    type: 'GET',
                    success: function(res) {
                        let msg = res.metadata ? res.metadata.message : 'Berhasil diproses.';
                        Swal.fire({
                            icon: 'success',
                            title: 'Dijadwalkan ke Queue!',
                            text: msg,
                            confirmButtonText: 'OK'
                        }).then(refreshQueueStatus);
                        queueToast(msg, 'success');
                    },
                    error: function(err) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Terjadi Kesalahan',
                            text: 'Gagal menghubungi server atau terjadi error saat memproses data.',
                            confirmButtonText: 'Tutup'
                        });
                    }
                });
            }
        });
    });
});
</script>
@endpush