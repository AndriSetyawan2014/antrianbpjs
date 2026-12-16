<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\data_taskid;
use Illuminate\Http\Request;
use App\Models\DataKodebooking;
use App\Helpers\BpjsHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Cache;
use Illuminate\Database\Schema\Blueprint;

class AntrianController extends Controller
{
    public function index()
    {
        // Cache seluruh data dashboard selama 5 menit (300 detik) untuk mengatasi loading lama
        $dashboardData = Cache::remember('dashboard_data_v1', 300, function () {
        $recentStart = Carbon::now()->subDays(90)->toDateString();

        // Group data for QLJ (bounded to recent 90 days for graph)
        $data_kodebooking = DataKodebooking::select('tanggalperiksa', 'message', DB::raw('count(*) as total'))
            ->where('tanggalperiksa', '>=', $recentStart)
            ->groupBy('tanggalperiksa', 'message')
            ->get();

        $TaskID = data_taskid::select('tanggal', 'message', DB::raw('count(*) as total'))
            ->where('tanggal', '>=', $recentStart)
            ->groupBy('tanggal', 'message')
            ->get();

        // Summary data (single pass per table instead of 2 queries per table)
        $qljKbStat = DB::table('data_kodebooking')
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN message IS NULL OR message != 'ok' THEN 1 ELSE 0 END) as rekap")
            ->first();
        $totalKodebooking = (int) ($qljKbStat->total ?? 0);
        $rekapKodebooking = (int) ($qljKbStat->rekap ?? 0);

        $qljTaskStat = DB::table('data_taskids')
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN message IS NULL OR message != 'success' THEN 1 ELSE 0 END) as rekap")
            ->first();
        $totalTaskId = (int) ($qljTaskStat->total ?? 0);
        $rekapTaskId = (int) ($qljTaskStat->rekap ?? 0);

        // QLKP data (single pass per table)
        $qlkpKbStat = DB::table('qlkp_data_kodebooking')
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN message IS NULL OR message != 'ok' THEN 1 ELSE 0 END) as rekap")
            ->first();
        $qlkptotalKodebooking = (int) ($qlkpKbStat->total ?? 0);
        $qlkprekapKodebooking = (int) ($qlkpKbStat->rekap ?? 0);

        $qlkpTaskStat = DB::table('qlkp_data_taskids')
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN message IS NULL OR message != 'success' THEN 1 ELSE 0 END) as rekap")
            ->first();
        $qlkptotalTaskId = (int) ($qlkpTaskStat->total ?? 0);
        $qlkprekapTaskId = (int) ($qlkpTaskStat->rekap ?? 0);

        // QLTMG data
        $qltmgtotalKodebooking = 0;
        $qltmgrekapKodebooking = 0;
        if (Schema::hasTable('qltmg_data_kodebooking')) {
            $qltmgKbStat = DB::table('qltmg_data_kodebooking')
                ->selectRaw("COUNT(*) as total, SUM(CASE WHEN message IS NULL OR message != 'ok' THEN 1 ELSE 0 END) as rekap")
                ->first();
            $qltmgtotalKodebooking = (int) ($qltmgKbStat->total ?? 0);
            $qltmgrekapKodebooking = (int) ($qltmgKbStat->rekap ?? 0);
        }

        $qltmgtotalTaskId = 0;
        $qltmgrekapTaskId = 0;
        if (Schema::hasTable('qltmg_data_taskids')) {
            $qltmgTaskStat = DB::table('qltmg_data_taskids')
                ->selectRaw("COUNT(*) as total, SUM(CASE WHEN message IS NULL OR message != 'success' THEN 1 ELSE 0 END) as rekap")
                ->first();
            $qltmgtotalTaskId = (int) ($qltmgTaskStat->total ?? 0);
            $qltmgrekapTaskId = (int) ($qltmgTaskStat->rekap ?? 0);
        }

        $qlkp_data_kodebooking = DB::table('qlkp_data_kodebooking')->select('message', DB::raw('COUNT(*) as total'))
            ->where('tanggalperiksa', '>=', $recentStart)
            ->groupBy('message')
            ->get();

        $qlkp_TaskID = DB::table('qlkp_data_taskids')->select('message', DB::raw('COUNT(*) as total'))
            ->where('tanggal', '>=', $recentStart)
            ->groupBy('message')
            ->get();

        // Prepare data for graph
        $graphData = [];
        foreach ($data_kodebooking as $item) {
            $graphData[] = [
                'Date' => $item->tanggalperiksa,
                'TaskID' => $item->message,
                'Kodebooking' => $item->total,
                'Status' => $item->message === 'ok' ? 'Berhasil' : 'Gagal',
            ];
        }

        foreach ($TaskID as $item) {
            $graphData[] = [
                'Date' => $item->tanggal,
                'TaskID' => $item->message,
                'Kodebooking' => $item->total,
                'Status' => $item->message === 'success' ? 'Berhasil' : 'Gagal',
            ];
        }

            return [
                'data_kodebooking' => $data_kodebooking,
                'dataTaskId' => $TaskID,
                'totalKodebooking' => $totalKodebooking,
                'rekapKodebooking' => $rekapKodebooking,
                'totalTaskId' => $totalTaskId,
                'rekapTaskId' => $rekapTaskId,
                'qlkptotalKodebooking' => $qlkptotalKodebooking,
                'qlkprekapKodebooking' => $qlkprekapKodebooking,
                'qlkptotalTaskId' => $qlkptotalTaskId,
                'qlkprekapTaskId' => $qlkprekapTaskId,
                'qlkp_data_kodebooking' => $qlkp_data_kodebooking,
                'qlkp_TaskID' => $qlkp_TaskID,
                'graphData' => json_encode($graphData),
            ];
        });

        return view('dashboard.index', $dashboardData);
    }

    // public function showKodeBooking($kodebooking)
    // {
    //     // Ambil data berdasarkan kodebooking
    //     $data_kodebooking = DataKodebooking::where('kodebooking', $kodebooking)->get();

    //     // Jika data tidak ditemukan, alihkan kembali ke halaman rekap
    //     if ($data_kodebooking->isEmpty()) {
    //         return redirect()->route('rekap_kodebooking')->with('error', 'Data tidak ditemukan untuk kodebooking: ' . $kodebooking);
    //     }

    //     // Tampilkan data ke view 'data_kodebooking'
    //     return view('data_kodebooking', compact('data_kodebooking'));
    // }

    public function monitoringTaskid(Request $request)
    {
        $branch = strtoupper($request->input('urlQL', 'QLJ'));
        if (!in_array($branch, ['QLJ', 'QLKP', 'QLTMG'], true)) {
            $branch = 'QLJ';
        }
        return $this->renderMonitoringTaskid($request, $branch);
    }

    public function qlkp_monitoringTaskid(Request $request)
    {
        return $this->renderMonitoringTaskid($request, 'QLKP');
    }

    public function qltmg_monitoringTaskid(Request $request)
    {
        return $this->renderMonitoringTaskid($request, 'QLTMG');
    }

    private function renderMonitoringTaskid(Request $request, string $branch = 'QLJ')
    {
        $today = date('Y-m-d');
        $start_date = $request->input('start_date', $today);
        $end_date = $request->input('end_date', $today);
        $kelengkapanFilter = $request->input('kelengkapan', '');
        $searchQuery = trim((string) $request->input('q', ''));
        $perPage = (int) $request->input('per_page', 50);
        if (!in_array($perPage, [25, 50, 100, 250], true)) {
            $perPage = 50;
        }

        $branchConfig = [
            'QLJ' => [
                'kb_table' => 'data_kodebooking',
                'task_table' => 'data_taskids',
                'title' => 'Monitoring Task ID Antrian — Yogyakarta',
                'filter_action' => url('/monitoring_taskid'),
                'table_id' => 'monitoring_taskid_table',
            ],
            'QLKP' => [
                'kb_table' => 'qlkp_data_kodebooking',
                'task_table' => 'qlkp_data_taskids',
                'title' => 'Monitoring Task ID Antrian — Kulon Progo',
                'filter_action' => url('/qlkp_monitoring_taskid'),
                'table_id' => 'qlkp_monitoring_taskid_table',
            ],
            'QLTMG' => [
                'kb_table' => 'qltmg_data_kodebooking',
                'task_table' => 'qltmg_data_taskids',
                'title' => 'Monitoring Task ID Antrian — Temanggung',
                'filter_action' => url('/qltmg_monitoring_taskid'),
                'table_id' => 'qltmg_monitoring_taskid_table',
            ],
        ];

        $cfg = $branchConfig[$branch] ?? $branchConfig['QLJ'];

        if (!Schema::hasTable($cfg['kb_table']) || !Schema::hasTable($cfg['task_table'])) {
            return redirect()->back()->with('error', "Tabel {$cfg['kb_table']} atau {$cfg['task_table']} tidak ditemukan.");
        }

        // 1. Ambil data kode booking berdasarkan rentang tanggal (dan filter pencarian jika ada)
        // Gunakan distinct/groupBy pada kodebooking untuk memastikan 1 kode booking hanya muncul 1 kali
        $kbSubQuery = DB::table($cfg['kb_table'])
            ->selectRaw('MAX(id) as max_id')
            ->whereBetween('tanggalperiksa', [$start_date, $end_date])
            ->groupBy('kodebooking');

        $kbQuery = DB::table($cfg['kb_table'] . ' as kb')
            ->joinSub($kbSubQuery, 'latest_kb', function ($join) {
                $join->on('kb.id', '=', 'latest_kb.max_id');
            })
            ->select(
                'kb.id', 'kb.kodebooking', 'kb.norm', 'kb.nojkn', 'kb.namadokter', 'kb.namaunit', 'kb.tanggalperiksa'
            );

        if ($searchQuery !== '') {
            $kbQuery->where(function ($q) use ($searchQuery) {
                $q->where('kb.kodebooking', 'like', "%{$searchQuery}%")
                  ->orWhere('kb.norm', 'like', "%{$searchQuery}%")
                  ->orWhere('kb.nojkn', 'like', "%{$searchQuery}%")
                  ->orWhere('kb.namadokter', 'like', "%{$searchQuery}%")
                  ->orWhere('kb.namaunit', 'like', "%{$searchQuery}%");
            });
        }

        $kodebookings = $kbQuery->orderBy('kb.tanggalperiksa', 'asc')->orderBy('kb.id', 'asc')->get();

        // 2. Ambil data_taskid menggunakan subquery (tanpa ribuan binding parameter di whereIn)
        $taskids = $kodebookings->isNotEmpty()
            ? DB::table($cfg['task_table'])
                ->select('kodebooking', 'taskid', 'waktu', 'jam', 'code', 'message', 'reupload', 'tanggal')
                ->whereIn('kodebooking', function ($q) use ($cfg, $start_date, $end_date) {
                    $q->select('kodebooking')
                      ->from($cfg['kb_table'])
                      ->whereBetween('tanggalperiksa', [$start_date, $end_date]);
                })
                ->get()
            : collect();

        $groupedTasks = [];
        foreach ($taskids as $t) {
            $groupedTasks[$t->kodebooking][$t->taskid] = $t;
        }

        // Helper cek apakah suatu Task ID sudah terkirim ke BPJS
        // Jika TaskID belum terkirim (baru tersimpan di server lokal / reupload=1 / code=0) maka belum dihitung
        $isTaskTerkirim = static function ($task): bool {
            if (!$task) {
                return false;
            }
            if ((int) ($task->reupload ?? 1) === 1) {
                return false;
            }
            $taskIdNum = (int) ($task->taskid ?? 0);
            $code = (int) ($task->code ?? 0);
            $msg = strtolower(trim((string) ($task->message ?? '')));

            // Khusus Task ID 99 (Batal), pesan "TaskId terakhir 99" dengan reupload=0 menandakan sudah terkirim di BPJS
            if ($taskIdNum === 99 && strpos($msg, 'taskid terakhir 99') !== false) {
                return true;
            }

            if ($code === 0 || $code === 201) {
                return false;
            }
            if (
                $msg === '' ||
                strpos($msg, 'taskid terakhir') !== false ||
                strpos($msg, 'menunggu') !== false ||
                strpos($msg, 'antrean') !== false ||
                strpos($msg, 'skipped') !== false
            ) {
                return false;
            }
            if ($code === 200 || $code === 208) {
                return true;
            }
            if (
                strpos($msg, 'ok') !== false ||
                strpos($msg, 'success') !== false ||
                strpos($msg, 'sudah ada') !== false
            ) {
                return true;
            }
            return false;
        };

        // Helper konversi waktu task ke detik epoch
        $getTaskSec = static function ($task): ?float {
            if (!$task) return null;
            if (!empty($task->waktu) && is_numeric($task->waktu)) {
                $w = (float) $task->waktu;
                return $w > 100000000000 ? ($w / 1000.0) : $w;
            }
            if (!empty($task->tanggal) && !empty($task->jam)) {
                $ts = strtotime($task->tanggal . ' ' . $task->jam);
                return $ts !== false ? (float) $ts : null;
            }
            if (!empty($task->waktu) && is_string($task->waktu)) {
                $ts = strtotime($task->waktu);
                return $ts !== false ? (float) $ts : null;
            }
            return null;
        };

        // 3. Evaluasi kelengkapan & waktu tunggu di sisi server untuk seluruh rentang tanggal
        // Aturan Kelengkapan Antrian:
        // 1. Lengkap:
        //    - terkirim TaskID 3, 4, 5
        //    - terkirim TaskID 3, 4, 5, 6, 7
        //    - terkirim TaskID 1, 2, 3, 4, 5
        //    - terkirim TaskID 1, 2, 3, 4, 5, 6, 7
        // 2. Lengkap tanpa TaskID 1, 2:
        //    - terkirim TaskID 3, 4, 5 (tanpa TaskID 1, 2 lengkap)
        //    - terkirim TaskID 3, 4, 5, 6, 7 (tanpa TaskID 1, 2 lengkap)
        // 3. Batal:
        //    - hanya TaskID 99 / TaskID Batal sudah terkirim
        // 4. Tidak Lengkap: selain kondisi di atas
        $countTotalAll = 0;
        $countLengkap = 0;
        $countLengkapTanpa12 = 0;
        $countLengkap15 = 0;
        $countLengkap17 = 0;
        $countLengkap35 = 0;
        $countLengkap37 = 0;
        $countBatal = 0;
        $countTidakLengkap = 0;

        $rowMetaMap = [];
        $filteredKodebookings = [];
        $diffs2to4 = [];
        $diffs3to4 = [];
        $diffsBoth = [];
        $evaluatedKbSet = [];

        foreach ($kodebookings as $kb) {
            $kbCode = $kb->kodebooking;
            $tMap = $groupedTasks[$kbCode] ?? [];

            $sent1 = $isTaskTerkirim($tMap[1] ?? null);
            $sent2 = $isTaskTerkirim($tMap[2] ?? null);
            $sent3 = $isTaskTerkirim($tMap[3] ?? null);
            $sent4 = $isTaskTerkirim($tMap[4] ?? null);
            $sent5 = $isTaskTerkirim($tMap[5] ?? null);
            $sent6 = $isTaskTerkirim($tMap[6] ?? null);
            $sent7 = $isTaskTerkirim($tMap[7] ?? null);
            $sent99 = $isTaskTerkirim($tMap[99] ?? null);

            // TaskID yang belum terkirim (baru tersimpan di server lokal) tidak dihitung
            $sent1and2 = ($sent1 && $sent2);
            $sent3to5 = ($sent3 && $sent4 && $sent5);
            $sent6and7 = ($sent6 && $sent7);
            $noSent6and7 = (!$sent6 && !$sent7);

            $isLengkap = false;
            $isLengkapTanpa12 = false;
            $isBatal = false;
            $subType = 'tidak_lengkap';
            $statusLabel = 'Tidak Lengkap';

            if ($sent99) {
                $isBatal = true;
                $subType = 'batal';
                $statusLabel = 'Batal (T99)';
                $countBatal++;
            } elseif ($sent3to5 && $sent6and7) {
                $isLengkap = true;
                if ($sent1and2) {
                    $subType = 't1_7';
                    $statusLabel = 'Lengkap (T1–7)';
                    $countLengkap17++;
                } else {
                    $isLengkapTanpa12 = true;
                    $subType = 't3_7';
                    $statusLabel = 'Lengkap tanpa T1,2 (T3–7)';
                    $countLengkap37++;
                }
            } elseif ($sent3to5 && $noSent6and7) {
                $isLengkap = true;
                if ($sent1and2) {
                    $subType = 't1_5';
                    $statusLabel = 'Lengkap (T1–5)';
                    $countLengkap15++;
                } else {
                    $isLengkapTanpa12 = true;
                    $subType = 't3_5';
                    $statusLabel = 'Lengkap tanpa T1,2 (T3–5)';
                    $countLengkap35++;
                }
            }

            $countTotalAll++;
            if ($isLengkap) {
                $countLengkap++;
                if ($isLengkapTanpa12) {
                    $countLengkapTanpa12++;
                }
            } elseif (!$isBatal) {
                $countTidakLengkap++;
            }

            if (!isset($rowMetaMap[$kbCode])) {
                // Pada kondisi batal, tidak perlu menghitung waktu tunggu
                // Hanya hitung waktu tunggu jika bukan batal dan Task ID terkait sudah terkirim ke BPJS
                $d24 = null;
                $d34 = null;
                if (!$isBatal) {
                    $s2 = $sent2 ? $getTaskSec($tMap[2] ?? null) : null;
                    $s3 = $sent3 ? $getTaskSec($tMap[3] ?? null) : null;
                    $s4 = $sent4 ? $getTaskSec($tMap[4] ?? null) : null;

                    $d24 = ($s2 !== null && $s4 !== null && $s4 >= $s2) ? ($s4 - $s2) : null;
                    $d34 = ($s3 !== null && $s4 !== null && $s4 >= $s3) ? ($s4 - $s3) : null;
                }

                $rowMetaMap[$kbCode] = [
                    'is_lengkap' => $isLengkap,
                    'is_lengkap_tanpa_12' => $isLengkapTanpa12,
                    'is_batal' => $isBatal,
                    'sub_type' => $subType,
                    'status_label' => $statusLabel,
                    'd24' => $d24,
                    'd34' => $d34,
                ];
            }

            $matchFilter = true;
            if ($kelengkapanFilter === 'lengkap') {
                $matchFilter = $isLengkap;
            } elseif ($kelengkapanFilter === 'lengkap_tanpa_12') {
                $matchFilter = $isLengkapTanpa12;
            } elseif ($kelengkapanFilter === 'batal' || $kelengkapanFilter === 'batal_99') {
                $matchFilter = $isBatal;
            } elseif ($kelengkapanFilter === 'tidak_lengkap') {
                $matchFilter = (!$isLengkap && !$isBatal);
            } elseif (in_array($kelengkapanFilter, ['t1_5', 't1_7', 't3_5', 't3_7'], true)) {
                $matchFilter = ($subType === $kelengkapanFilter);
            }

            if ($matchFilter) {
                $filteredKodebookings[] = $kb;
                if (!$isBatal && !isset($evaluatedKbSet[$kbCode])) {
                    $evaluatedKbSet[$kbCode] = true;
                    $d24 = $rowMetaMap[$kbCode]['d24'];
                    $d34 = $rowMetaMap[$kbCode]['d34'];
                    if ($d24 !== null) $diffs2to4[] = $d24;
                    if ($d34 !== null) $diffs3to4[] = $d34;
                    if ($d24 !== null && $d34 !== null) $diffsBoth[] = ($d24 + $d34) / 2.0;
                }
            }
        }

        $avg2to4 = count($diffs2to4) > 0 ? (array_sum($diffs2to4) / count($diffs2to4)) : null;
        $avg3to4 = count($diffs3to4) > 0 ? (array_sum($diffs3to4) / count($diffs3to4)) : null;
        if (count($diffsBoth) > 0) {
            $avgCombined = array_sum($diffsBoth) / count($diffsBoth);
        } elseif ($avg2to4 !== null && $avg3to4 !== null) {
            $avgCombined = ($avg2to4 + $avg3to4) / 2.0;
        } else {
            $avgCombined = $avg2to4 ?? $avg3to4;
        }

        $evalSummary = [
            'countTotalAll' => $countTotalAll,
            'countLengkap' => $countLengkap,
            'countLengkapTanpa12' => $countLengkapTanpa12,
            'countLengkap15' => $countLengkap15,
            'countLengkap17' => $countLengkap17,
            'countLengkap35' => $countLengkap35,
            'countLengkap37' => $countLengkap37,
            'countBatal' => $countBatal,
            'countTidakLengkap' => $countTidakLengkap,
            'avg2to4' => $avg2to4,
            'avg3to4' => $avg3to4,
            'avgCombined' => $avgCombined,
            'count2to4' => count($diffs2to4),
            'count3to4' => count($diffs3to4),
            'countBoth' => count($diffsBoth),
        ];

        // 4. Paginate di sisi server agar browser hanya me-render 50 baris per halaman (anti crash)
        $currentPage = \Illuminate\Pagination\Paginator::resolveCurrentPage('page');
        $totalFiltered = count($filteredKodebookings);
        $pageItems = array_slice($filteredKodebookings, ($currentPage - 1) * $perPage, $perPage);

        $paginatedKodebookings = new \Illuminate\Pagination\LengthAwarePaginator(
            $pageItems,
            $totalFiltered,
            $perPage,
            $currentPage,
            [
                'path' => $cfg['filter_action'],
                'query' => $request->query(),
            ]
        );

        // 5. Ambil data SEP dari vclaim_kunjungan HANYA untuk baris di halaman aktif (sangat cepat)
        $pageNojkns = collect($pageItems)->pluck('nojkn')->filter()->unique()->values()->toArray();
        $vclaimMap = [];
        if (!empty($pageNojkns) && Schema::hasTable('vclaim_kunjungan')) {
            $vclaims = DB::table('vclaim_kunjungan')
                ->select('no_kartu', 'tgl_kunjungan', 'no_sep')
                ->whereIn('no_kartu', $pageNojkns)
                ->whereBetween('tgl_kunjungan', [$start_date, $end_date])
                ->get();

            foreach ($vclaims as $v) {
                $tgl = $v->tgl_kunjungan ? substr((string) $v->tgl_kunjungan, 0, 10) : '';
                $vclaimMap[$v->no_kartu][$tgl] = $v->no_sep;
            }
        }

        // Hanya kirim groupedTasks & rowMetaMap milik halaman aktif ke Blade agar memori ringan
        $pageGroupedTasks = [];
        $pageRowMetaMap = [];
        foreach ($pageItems as $item) {
            $k = $item->kodebooking;
            if (isset($groupedTasks[$k])) {
                $pageGroupedTasks[$k] = $groupedTasks[$k];
            }
            if (isset($rowMetaMap[$k])) {
                $pageRowMetaMap[$k] = $rowMetaMap[$k];
            }
        }
        $groupedTasks = $pageGroupedTasks;
        $rowMetaMap = $pageRowMetaMap;
        $kodebookings = $paginatedKodebookings;

        $monitoringTitle = $cfg['title'];
        $filterAction = $cfg['filter_action'];
        $detailBaseUrl = $cfg['filter_action'];
        $tableId = $cfg['table_id'];
        $urlQL = $branch;

        return view('monitoring_taskid', compact(
            'kodebookings',
            'groupedTasks',
            'rowMetaMap',
            'evalSummary',
            'start_date',
            'end_date',
            'vclaimMap',
            'monitoringTitle',
            'filterAction',
            'detailBaseUrl',
            'tableId',
            'urlQL',
            'kelengkapanFilter',
            'searchQuery',
            'perPage'
        ));
    }

    public function getMonitoringTaskidDetail(Request $request, $kodebooking)
    {
        $branch = strtoupper($request->input('urlQL', 'QLJ'));
        return $this->fetchMonitoringTaskidDetail($kodebooking, $branch);
    }

    public function getQlkpMonitoringTaskidDetail($kodebooking)
    {
        return $this->fetchMonitoringTaskidDetail($kodebooking, 'QLKP');
    }

    public function getQltmgMonitoringTaskidDetail($kodebooking)
    {
        return $this->fetchMonitoringTaskidDetail($kodebooking, 'QLTMG');
    }

    private function fetchMonitoringTaskidDetail($kodebooking, string $branch = 'QLJ')
    {
        $tableMap = [
            'QLJ' => 'data_taskids',
            'QLKP' => 'qlkp_data_taskids',
            'QLTMG' => 'qltmg_data_taskids',
        ];
        $table = $tableMap[$branch] ?? 'data_taskids';

        $taskids = DB::table($table)
            ->where('kodebooking', $kodebooking)
            ->orderBy('taskid', 'asc')
            ->get();

        return response()->json([
            'metadata' => [
                'code' => 200,
                'message' => 'Sukses'
            ],
            'response' => $taskids
        ]);
    }

    public function data_kodebooking_jogja(Request $request)
    {
    // Mendapatkan tanggal hari ini
    $today = date('Y-m-d');

    // Mendapatkan parameter tanggal dari request atau gunakan tanggal hari ini sebagai default
    $start_date = $request->input('start_date', $today);
    $end_date = $request->input('end_date', $today);
    $codeFilter = $request->input('code');

    // Query untuk mengambil data kode booking berdasarkan rentang tanggal
    $query = DataKodebooking::whereBetween('tanggalperiksa', [$start_date, $end_date]);

    if ($codeFilter !== null && $codeFilter !== '') {
        if ($codeFilter === 'error') {
            $query->whereNotIn('code', [200, 0])
                  ->whereNotNull('code'); // ensure it doesn't count nulls as errors if any
        } else {
            $query->where('code', $codeFilter);
        }
    }

    $data_kodebooking = $query->get();

    // Mengirim data ke view
    return view('data_kodebooking', compact('data_kodebooking', 'start_date', 'end_date'));
    }

    public function data_kodebooking(Request $request)
    {
        return $this->data_kodebooking_jogja($request);
    }

public function rekapKodeBooking(Request $request)
{
    // Ambil nilai tanggal, start_date, end_date, dan message dari parameter
    $tanggal = $request->input('filter_date');
    $startDate = $request->input('start_date');
    $endDate = $request->input('end_date');
    $messageFilter = $request->input('message');

    // Validasi format tanggal jika diberikan
    if ($tanggal && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
        return redirect()->back()->with('error', 'Format tanggal tidak valid.');
    }
    if ($startDate && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
        return redirect()->back()->with('error', 'Format start date tidak valid.');
    }
    if ($endDate && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
        return redirect()->back()->with('error', 'Format end date tidak valid.');
    }

    // Jika start_date atau end_date tidak diberikan, default ke hari ini
    if (!$startDate) {
        $startDate = Carbon::now()->toDateString();
    }
    if (!$endDate) {
        $endDate = Carbon::now()->toDateString();
    }

    // Jika ada filter message, ambil detail data sesuai message dan rentang tanggal
    if ($messageFilter !== null && $messageFilter !== '') {
        $detailQuery = DB::table('data_kodebooking')
            ->whereBetween('tanggalperiksa', [$startDate, $endDate]);

        if ($messageFilter === '__EMPTY__') {
            $detailQuery->where(function ($q) {
                $q->whereNull('message')->orWhere('message', '');
            });
        } else {
            $detailQuery->where(DB::raw("CASE
                WHEN message LIKE '%sudah terbit SEP%' THEN 'sudah terbit SEP'
                WHEN message LIKE '%Rujukan untuk tanggal%' AND message LIKE '%tidak valid / masa berlaku habis%' THEN 'masa berlaku habis'
                ELSE message
            END"), '=', $messageFilter);
        }

        $detailData = $detailQuery->get();

        return view('rekap_kodebooking', compact('detailData', 'messageFilter', 'startDate', 'endDate'));
    }

    // Query untuk rekap data berdasarkan rentang tanggal
    $data = DB::table('data_kodebooking')
        ->select(
            DB::raw("CASE
                WHEN message IS NULL OR message = '' THEN '__EMPTY__'
                WHEN message LIKE '%sudah terbit SEP%' THEN 'sudah terbit SEP'
                WHEN message LIKE '%Rujukan untuk tanggal%' AND message LIKE '%tidak valid / masa berlaku habis%' THEN 'masa berlaku habis'
                ELSE message
            END AS message_all"),
            DB::raw('COUNT(*) as total')
        )
        ->whereBetween('tanggalperiksa', [$startDate, $endDate]) // Filter rentang tanggal
        ->groupBy('message_all')
        ->orderByDesc('total')
        ->get();

    // Kirim data rekap ke view
    return view('rekap_kodebooking', compact('data', 'startDate', 'endDate'));
}

    // Method untuk menampilkan detail data kodebooking berdasarkan kodebooking
    public function showKodeBooking($kodebooking)
    {
        // Ambil data berdasarkan kodebooking (gunakan first() jika hanya ingin satu data)
        $data_kodebooking = DataKodebooking::where('kodebooking', $kodebooking)->get();

        // Jika tidak ada data untuk kodebooking yang diberikan, tampilkan pesan error
        if ($data_kodebooking->isEmpty()) {
            return redirect()->route('rekap_kodebooking')->with('error', 'Data tidak ditemukan untuk kodebooking: ' . $kodebooking);
        }

        // Tampilkan data ke view data_kodebooking
        return view('data_kodebooking', compact('data_kodebooking'));
    }

    // Method untuk TaskID tetap ada
    public function TaskID(Request $request)
    {
        $messageFilter = $request->input('message');
        $filterDate = $request->input('filter_date');
        $startDate = $request->input('start_date', date('Y-m-d')); // Default to today
        $endDate = $request->input('end_date', date('Y-m-d')); // Default to today

        $TaskID = DB::table('data_taskids as dt')
            ->leftJoin('data_kodebooking as dk', 'dt.kodebooking', '=', 'dk.kodebooking')
            ->select(
                'dt.id', 'dt.kodebooking', 'dt.taskid', 'dt.waktu', 'dt.idpendaftaran', 'dt.jam', 'dt.code', 'dt.message', 'dt.tanggal', 'dt.request', 'dt.response', 'dt.reupload', 'dt.created_by', 'dt.updated_by',
                'dk.norm', 'dk.tanggalperiksa',
                'dk.namadokter', 'dk.namaunit as namapoli', 'dk.jammulai', 'dk.jamakhir'
            );

        if ($messageFilter !== null && $messageFilter !== '') {
            if ($messageFilter === '__EMPTY__') {
                $TaskID->where(function ($q) {
                    $q->whereNull('dt.message')->orWhere('dt.message', '=', '');
                });
            } else {
                $TaskID->where('dt.message', '=', $messageFilter);
            }
        }

        if ($filterDate) {
            $TaskID->where('dt.tanggal', '=', $filterDate);
        } elseif ($startDate && $endDate) {
            $TaskID->whereBetween('dt.tanggal', [$startDate, $endDate]);
        } elseif ($startDate) {
            $TaskID->where('dt.tanggal', '>=', $startDate);
        } elseif ($endDate) {
            $TaskID->where('dt.tanggal', '<=', $endDate);
        } else {
            $TaskID->where('dt.tanggal', '=', date('Y-m-d'));
        }

        $TaskID->orderBy('dt.kodebooking', 'asc')->orderBy('dt.taskid', 'asc');
        $TaskID = $TaskID->get()->unique('id')->values();

        $messageOptions = $this->getTaskIdMessageOptions('data_taskids', $startDate, $endDate);

        return view('TaskID', compact('TaskID', 'startDate', 'endDate', 'filterDate', 'messageFilter', 'messageOptions'));
    }

    private function getTaskIdMessageOptions(string $table, string $startDate, string $endDate): array
    {
        return Cache::remember("taskid_msg_opts:{$table}:{$startDate}:{$endDate}", 60, function () use ($table, $startDate, $endDate) {
            return DB::table($table)
                ->whereBetween('tanggal', [$startDate, $endDate])
                ->whereNotNull('message')
                ->where('message', '!=', '')
                ->distinct()
                ->orderBy('message')
                ->pluck('message')
                ->toArray();
        });
    }

    public function rekapTaskId(Request $request)
    {
        if ($request->filled('message')) {
            return $this->TaskID($request);
        }

        // Ambil nilai start_date dan end_date dari request
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        // Validasi format tanggal jika diberikan
        if ($startDate && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
            return redirect()->back()->with('error', 'Format start date tidak valid.');
        }
        if ($endDate && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
            return redirect()->back()->with('error', 'Format end date tidak valid.');
        }

        // Jika start_date atau end_date tidak diberikan, default ke hari ini
        if (!$startDate) {
            $startDate = Carbon::now()->toDateString();
        }
        if (!$endDate) {
            $endDate = Carbon::now()->toDateString();
        }

        // Query untuk rekap data berdasarkan rentang tanggal per message
        $TaskID = data_taskid::select(DB::raw('message, COUNT(*) as total'))
            ->whereBetween('tanggal', [$startDate, $endDate])
            ->groupBy('message')
            ->orderByDesc('total')
            ->get();

        return view('rekap_taskid', compact('TaskID', 'startDate', 'endDate'));
    }

public function qlkp_datakodebooking(Request $request)
{
    // Gunakan Carbon untuk parsing tanggal dengan format yang sesuai
    $startDate = Carbon::parse($request->input('start_date', date('Y-m-d')))->format('Y-m-d');
    $endDate = Carbon::parse($request->input('end_date', date('Y-m-d')))->format('Y-m-d');
    $messageFilter = $request->input('message');
    $codeFilter = $request->input('code');

    // Ambil data dari database dengan filter tanggal yang tepat
    $query = DB::table('qlkp_data_kodebooking')
        ->when($messageFilter, function ($query, $messageFilter) {
            $query->where('message', 'like', "%{$messageFilter}%");
        })
        ->whereBetween('tanggalperiksa', [$startDate, $endDate]);

    if ($codeFilter !== null && $codeFilter !== '') {
        if ($codeFilter === 'error') {
            $query->whereNotIn('code', [200, 0])
                  ->whereNotNull('code');
        } else {
            $query->where('code', $codeFilter);
        }
    }

    $qlkp_data_kodebooking = $query->get();

    // Kembalikan data ke view
    return view('qlkp_data_kodebooking', compact('qlkp_data_kodebooking', 'startDate', 'endDate'));
}

    public function qlkp_rekap_kodebooking(Request $request)
    {
        // Ambil nilai start_date dan end_date dari request
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $messageFilter = $request->input('message');
    
        // Validasi format tanggal jika diberikan
        if ($startDate && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
            return redirect()->back()->with('error', 'Format start date tidak valid.');
        }
        if ($endDate && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
            return redirect()->back()->with('error', 'Format end date tidak valid.');
        }

        // Jika start_date atau end_date tidak diberikan, default ke hari ini
        if (!$startDate) {
            $startDate = Carbon::now()->toDateString();
        }
        if (!$endDate) {
            $endDate = Carbon::now()->toDateString();
        }

        // Jika ada filter message, ambil detail data sesuai message dan rentang tanggal
        if ($messageFilter !== null && $messageFilter !== '') {
            $detailQuery = DB::table('qlkp_data_kodebooking')
                ->whereBetween('tanggalperiksa', [$startDate, $endDate]);

            if ($messageFilter === '__EMPTY__') {
                $detailQuery->where(function ($q) {
                    $q->whereNull('message')->orWhere('message', '');
                });
            } else {
                $detailQuery->where(DB::raw("CASE
                    WHEN message LIKE '%sudah terbit SEP%' THEN 'sudah terbit SEP'
                    WHEN message LIKE '%Rujukan untuk tanggal%' AND message LIKE '%tidak valid / masa berlaku habis%' THEN 'masa berlaku habis'
                    ELSE message
                END"), '=', $messageFilter);
            }

            $detailData = $detailQuery->get();

            return view('qlkp_rekap_kodebooking', compact('detailData', 'messageFilter', 'startDate', 'endDate'));
        }

        // Jika tidak ada filter message, ambil data ringkasan berdasarkan rentang tanggal
        $data = DB::table('qlkp_data_kodebooking')
            ->select(DB::raw("CASE
                WHEN message IS NULL OR message = '' THEN '__EMPTY__'
                WHEN message LIKE '%sudah terbit SEP%' THEN 'sudah terbit SEP'
                WHEN message LIKE '%Rujukan untuk tanggal%' AND message LIKE '%tidak valid / masa berlaku habis%' THEN 'masa berlaku habis'
                ELSE message
            END as message_all"), DB::raw('count(*) as total'))
            ->whereBetween('tanggalperiksa', [$startDate, $endDate]) // Filter rentang tanggal
            ->groupBy('message_all')
            ->get();

        return view('qlkp_rekap_kodebooking', compact('data', 'startDate', 'endDate'));
    }

    public function qlkp_TaskID(Request $request)
    {
    // Ambil data filter message dan tanggal dari query string
    $messageFilter = $request->input('message');
    $filterDate = $request->input('filter_date'); // Ambil filter_date jika ada
    $startDate = $request->input('start_date', date('Y-m-d')); // Default ke tanggal hari ini jika tidak ada
    $endDate = $request->input('end_date', date('Y-m-d')); // Default ke tanggal hari ini jika tidak ada

    // Query untuk mengambil data taskid berdasarkan filter message dan tanggal, join dengan kodebooking untuk dokter & poli & jadwal
    // Hanya ambil kolom yang dibutuhkan (hindari request/response TEXT besar)
    $qlkp_TaskID = DB::table('qlkp_data_taskids as dt')
        ->leftJoin('qlkp_data_kodebooking as dk', 'dt.kodebooking', '=', 'dk.kodebooking')
        ->select(
            'dt.id', 'dt.kodebooking', 'dt.taskid', 'dt.waktu', 'dt.idpendaftaran', 'dt.jam', 'dt.code', 'dt.message', 'dt.tanggal', 'dt.request', 'dt.response', 'dt.reupload', 'dt.created_by', 'dt.updated_by',
            'dk.norm', 'dk.tanggalperiksa',
            'dk.namadokter', 'dk.namaunit as namapoli', 'dk.jammulai', 'dk.jamakhir'
        );

    // Filter berdasarkan message yang sesuai
    if ($messageFilter !== null && $messageFilter !== '') {
        if ($messageFilter === '__EMPTY__') {
            $qlkp_TaskID->where(function ($q) {
                $q->whereNull('dt.message')->orWhere('dt.message', '=', '');
            });
        } else {
            $qlkp_TaskID->where('dt.message', '=', $messageFilter);
        }
    }

    // Filter berdasarkan filter_date yang dipilih di halaman Rekap Task ID
    if ($filterDate) {
        $qlkp_TaskID->where('dt.tanggal', '=', $filterDate); // Sesuaikan dengan kolom tanggal
    } else {
    // Jika tidak ada filter tanggal, filter berdasarkan rentang tanggal
    if ($startDate && $endDate) {
        $qlkp_TaskID->whereBetween('dt.tanggal', [$startDate, $endDate]);
    } elseif ($startDate) {
        $qlkp_TaskID->where('dt.tanggal', '>=', $startDate);
    } elseif ($endDate) {
        $qlkp_TaskID->where('dt.tanggal', '<=', $endDate);
    }
    }
    // Urutkan berdasarkan kodebooking lalu taskid
    $qlkp_TaskID->orderBy('dt.kodebooking', 'asc')->orderBy('dt.taskid', 'asc');

    // Ambil data sesuai filter
    $qlkp_TaskID = $qlkp_TaskID->get()->unique('id')->values();

    $messageOptions = $this->getTaskIdMessageOptions('qlkp_data_taskids', $startDate, $endDate);

    // Kirimkan data ke view qlkp_TaskID
    return view('qlkp_TaskID', compact(
        'qlkp_TaskID', 'startDate', 'endDate', 'filterDate', 'messageFilter', 'messageOptions'
    ));
    }

    private function ensureBpjsJadwalTableExists()
    {
        if (!Schema::hasTable('bpjs_jadwal_dokter')) {
            Schema::create('bpjs_jadwal_dokter', function (Blueprint $table) {
                $table->id();
                $table->string('kode_ql', 10)->index();
                $table->date('tanggal')->index();
                $table->string('kodepoli', 20)->nullable();
                $table->string('namapoli', 100)->nullable();
                $table->string('kodedokter', 50)->nullable();
                $table->string('namadokter', 150)->nullable();
                $table->string('jadwal', 50)->nullable();
                $table->string('buka', 10)->nullable();
                $table->string('tutup', 10)->nullable();
                $table->integer('kapasitaspasien')->nullable();
                $table->tinyInteger('libur')->default(0);
                $table->timestamps();
                $table->unique(['kode_ql', 'tanggal', 'kodedokter', 'kodepoli', 'jadwal'], 'bpjs_jadwal_unique');
            });
        }
    }

    public function sync_jadwal_bpjs_by_branch(Request $request, string $urlQL = 'QLKP')
    {
        $startDate = $request->input('start_date', Carbon::now()->toDateString());
        $endDate = $request->input('end_date', Carbon::now()->toDateString());
        $urlQL = strtoupper($urlQL);

        $tableKb = 'data_kodebooking';
        if ($urlQL === 'QLKP') {
            $tableKb = 'qlkp_data_kodebooking';
        } elseif ($urlQL === 'QLTMG') {
            $tableKb = 'qltmg_data_kodebooking';
        }

        $this->ensureBpjsJadwalTableExists();

        $poliList = [];
        if (Schema::hasTable($tableKb)) {
            $poliList = DB::table($tableKb)
                ->whereBetween('tanggalperiksa', [$startDate, $endDate])
                ->whereNotNull('kodeunit')
                ->where('kodeunit', '!=', '')
                ->distinct()
                ->pluck('kodeunit')
                ->toArray();
        }

        if (empty($poliList)) {
            $poliList = ['BED', 'OBG', 'ANA', 'INT', 'MAT', 'JIW', 'SAR', 'GIG', 'THT', 'KUL', 'PAR'];
        }

        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);
        $totalSynced = 0;
        $upsertRows = [];
        $nowTs = now();

        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            $tglStr = $date->toDateString();
            foreach ($poliList as $kodepoli) {
                $schedules = BpjsHelper::getAntrolJadwalDokterData($urlQL, $kodepoli, $tglStr);
                if (!empty($schedules) && is_array($schedules)) {
                    foreach ($schedules as $sch) {
                        $jadwal = $sch['jadwal'] ?? '';
                        $buka = null;
                        $tutup = null;
                        if (!empty($jadwal) && strpos($jadwal, '-') !== false) {
                            $parts = explode('-', $jadwal);
                            $buka = trim($parts[0] ?? '');
                            $tutup = trim($parts[1] ?? '');
                        }

                        $upsertRows[] = [
                            'kode_ql'         => $urlQL,
                            'tanggal'         => $tglStr,
                            'kodedokter'      => (string)($sch['kodedokter'] ?? ''),
                            'kodepoli'        => (string)($sch['kodepoli'] ?? $kodepoli),
                            'jadwal'          => $jadwal,
                            'namadokter'      => $sch['namadokter'] ?? null,
                            'namapoli'        => $sch['namapoli'] ?? null,
                            'buka'            => $buka,
                            'tutup'           => $tutup,
                            'kapasitaspasien' => $sch['kapasitaspasien'] ?? null,
                            'libur'           => $sch['libur'] ?? 0,
                            'updated_at'      => $nowTs,
                            'created_at'      => $nowTs,
                        ];
                        $totalSynced++;
                    }
                }
            }
        }

        foreach (array_chunk($upsertRows, 500) as $chunk) {
            DB::table('bpjs_jadwal_dokter')->upsert(
                $chunk,
                ['kode_ql', 'tanggal', 'kodedokter', 'kodepoli', 'jadwal'],
                ['namadokter', 'namapoli', 'buka', 'tutup', 'kapasitaspasien', 'libur', 'updated_at']
            );
        }

        return response()->json([
            'metadata' => [
                'code' => 200,
                'message' => "Berhasil menyinkronkan {$totalSynced} data jadwal dokter dari BPJS Bridging ({$urlQL})."
            ],
            'total_synced' => $totalSynced
        ]);
    }

    public function qlkp_sync_jadwal_bpjs(Request $request)
    {
        return $this->sync_jadwal_bpjs_by_branch($request, 'QLKP');
    }

    public function sync_jadwal_bpjs(Request $request)
    {
        return $this->sync_jadwal_bpjs_by_branch($request, 'QLJ');
    }

    public function qltmg_sync_jadwal_bpjs(Request $request)
    {
        return $this->sync_jadwal_bpjs_by_branch($request, 'QLTMG');
    }

    public function kesesuaian_jadwal_by_branch(Request $request, string $urlQL = 'QLKP')
    {
        $urlQL = strtoupper($urlQL);
        $today = Carbon::now();
        $startDate = $request->input('start_date', $today->copy()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', $today->toDateString());
        $statusFilter = $request->input('status');
        $dokterFilter = $request->input('namadokter');
        $poliFilter = $request->input('nmpoli');

        $config = [
            'table_kb' => 'qlkp_data_kodebooking',
            'table_task' => 'qlkp_data_taskids',
            'view' => 'qlkp_kesesuaian_jadwal',
            'nmkc' => 'SLEMAN',
            'nmppk' => 'RSU QUEEN LATIFA KULON PROGO',
            'cache_prefix' => 'qlkp',
        ];

        if ($urlQL === 'QLJ') {
            $config = [
                'table_kb' => 'data_kodebooking',
                'table_task' => 'data_taskids',
                'view' => 'kesesuaian_jadwal',
                'nmkc' => 'SLEMAN / YOGYAKARTA',
                'nmppk' => 'RS QUEEN LATIFA YOGYAKARTA',
                'cache_prefix' => 'qlj',
            ];
        } elseif ($urlQL === 'QLTMG') {
            $config = [
                'table_kb' => 'qltmg_data_kodebooking',
                'table_task' => 'qltmg_data_taskids',
                'view' => 'qltmg_kesesuaian_jadwal',
                'nmkc' => 'MAGELANG / TEMANGGUNG',
                'nmppk' => 'RSU QUEEN LATIFA TEMANGGUNG',
                'cache_prefix' => 'qltmg',
            ];
        }

        $tableKb = $config['table_kb'];
        $tableTask = $config['table_task'];

        if (!Schema::hasTable($tableKb) || !Schema::hasTable($tableTask)) {
            return redirect()->back()->with('error', "Tabel {$tableKb} atau {$tableTask} tidak ditemukan.");
        }

        $this->ensureBpjsJadwalTableExists();

        // Ambil jadwal resmi HFIS BPJS yang sudah disinkronkan
        $bpjsJadwalRecords = DB::table('bpjs_jadwal_dokter')
            ->where('kode_ql', $urlQL)
            ->whereBetween('tanggal', [$startDate, $endDate])
            ->get();

        $bpjsJadwalMap = [];
        foreach ($bpjsJadwalRecords as $bj) {
            $keyDokter = $bj->tanggal . '|' . trim($bj->kodedokter);
            $keyNama = $bj->tanggal . '|' . strtoupper(trim($bj->namadokter));
            $bpjsJadwalMap[$keyDokter] = $bj;
            $bpjsJadwalMap[$keyNama] = $bj;
        }

        // Ambil data jampraktek dari antrean_per_tanggal_logs (data antrean BPJS)
        $antrolLogMap = [];
        if (Schema::hasTable('antrean_per_tanggal_logs')) {
            $antrolLogs = DB::table('antrean_per_tanggal_logs')
                ->where('kode_ql', $urlQL)
                ->whereBetween('tanggal', [$startDate, $endDate])
                ->whereNotNull('jampraktek')
                ->where('jampraktek', '!=', '')
                ->select('tanggal', 'kodedokter', 'kodepoli', 'jampraktek')
                ->distinct()
                ->get();

            foreach ($antrolLogs as $al) {
                $key = $al->tanggal . '|' . trim($al->kodedokter);
                if (!isset($antrolLogMap[$key])) {
                    $antrolLogMap[$key] = $al->jampraktek;
                }
            }
        }

        $cacheKeyDokter = "{$config['cache_prefix']}_list_dokter_v2";
        $listDokter = Cache::remember($cacheKeyDokter, 600, function () use ($tableKb) {
            return DB::table($tableKb)
                ->whereNotNull('namadokter')
                ->where('namadokter', '!=', '')
                ->distinct()
                ->pluck('namadokter')
                ->map(function ($v) {
                    return trim((string) $v);
                })
                ->filter()
                ->unique(function ($v) {
                    return strtoupper($v);
                })
                ->sort(SORT_NATURAL | SORT_FLAG_CASE)
                ->values();
        });

        $cacheKeyPoli = "{$config['cache_prefix']}_list_poli_v2";
        $listPoli = Cache::remember($cacheKeyPoli, 600, function () use ($tableKb) {
            return DB::table($tableKb)
                ->whereNotNull('namaunit')
                ->where('namaunit', '!=', '')
                ->distinct()
                ->pluck('namaunit')
                ->map(function ($v) {
                    return trim((string) $v);
                })
                ->filter()
                ->unique(function ($v) {
                    return strtoupper($v);
                })
                ->sort(SORT_NATURAL | SORT_FLAG_CASE)
                ->values();
        });

        $query = DB::table($tableKb)
            ->select(
                'tanggalperiksa',
                'bpjs_kodedokter',
                'kodeunit as kodepoli',
                'namadokter',
                'namaunit as nmpoli',
                'jammulai',
                'jamakhir'
            )
            ->whereBetween('tanggalperiksa', [$startDate, $endDate])
            ->whereNotNull('namadokter')
            ->where('namadokter', '!=', '')
            ->groupBy('tanggalperiksa', 'bpjs_kodedokter', 'kodeunit', 'namadokter', 'namaunit', 'jammulai', 'jamakhir');

        if ($dokterFilter) {
            $query->whereRaw('UPPER(TRIM(namadokter)) = ?', [strtoupper(trim($dokterFilter))]);
        }
        if ($poliFilter) {
            $query->whereRaw('UPPER(TRIM(namaunit)) = ?', [strtoupper(trim($poliFilter))]);
        }

        $schedules = $query->orderBy('tanggalperiksa', 'asc')
            ->orderBy('namadokter', 'asc')
            ->get();

        $task4Records = DB::table("{$tableTask} as t")
            ->join("{$tableKb} as kb", 't.kodebooking', '=', 'kb.kodebooking')
            ->where('t.taskid', 4)
            ->whereBetween('kb.tanggalperiksa', [$startDate, $endDate])
            ->select(
                'kb.kodebooking',
                'kb.nojkn',
                'kb.norm',
                'kb.tanggalperiksa',
                'kb.namadokter',
                'kb.namaunit',
                'kb.jammulai',
                'kb.jamakhir',
                't.tanggal',
                't.jam',
                't.waktu'
            )
            ->orderBy('t.waktu', 'asc')
            ->get();

        $firstTask4Map = [];
        foreach ($task4Records as $t4) {
            $jm = $t4->jammulai ? substr($t4->jammulai, 0, 5) : '';
            $ja = $t4->jamakhir ? substr($t4->jamakhir, 0, 5) : '';
            $key = $t4->tanggalperiksa . '|' . trim($t4->namadokter) . '|' . trim($t4->namaunit) . '|' . $jm . '|' . $ja;
            if (!isset($firstTask4Map[$key])) {
                $firstTask4Map[$key] = $t4;
            }
        }

        $firstBookingRecords = DB::table($tableKb)
            ->whereBetween('tanggalperiksa', [$startDate, $endDate])
            ->whereNotNull('namadokter')
            ->where('namadokter', '!=', '')
            ->select(
                'kodebooking',
                'nojkn',
                'norm',
                'tanggalperiksa',
                'namadokter',
                'namaunit',
                'jammulai',
                'jamakhir'
            )
            ->orderBy('noantrian', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $firstBookingMap = [];
        foreach ($firstBookingRecords as $fb) {
            $jm = $fb->jammulai ? substr($fb->jammulai, 0, 5) : '';
            $ja = $fb->jamakhir ? substr($fb->jamakhir, 0, 5) : '';
            $key = $fb->tanggalperiksa . '|' . trim($fb->namadokter) . '|' . trim($fb->namaunit) . '|' . $jm . '|' . $ja;
            if (!isset($firstBookingMap[$key])) {
                $firstBookingMap[$key] = $fb;
            }
        }

        $allNojkn = $task4Records->pluck('nojkn')
            ->merge($firstBookingRecords->pluck('nojkn'))
            ->filter()
            ->unique()
            ->toArray();

        $kdppk = config('bpjs.vclaim_kode_ppk.' . $urlQL, env('BPJS_VCLAIM_KODEPPK_' . $urlQL, '-'));
        if (empty($kdppk)) {
            $kdppk = '-';
        }

        $vclaimNames = [];
        $vclaimSeps = [];
        if (!empty($allNojkn) && Schema::hasTable('vclaim_kunjungan')) {
            $vclaimRows = DB::table('vclaim_kunjungan')
                ->whereIn('no_kartu', $allNojkn)
                ->whereBetween('tgl_kunjungan', [$startDate, $endDate])
                ->select('no_kartu', 'tgl_kunjungan', 'nama', 'no_sep')
                ->get();

            foreach ($vclaimRows as $vr) {
                if (!empty($vr->nama) && !isset($vclaimNames[$vr->no_kartu])) {
                    $vclaimNames[$vr->no_kartu] = $vr->nama;
                }
                if (!empty($vr->no_sep)) {
                    $sepKey = $vr->no_kartu . '|' . $vr->tgl_kunjungan;
                    if (!isset($vclaimSeps[$sepKey])) {
                        $vclaimSeps[$sepKey] = $vr->no_sep;
                    }
                    if (!isset($vclaimSeps[$vr->no_kartu])) {
                        $vclaimSeps[$vr->no_kartu] = $vr->no_sep;
                    }
                }
            }
        }

        $daysMap = [
            'Sunday' => 'MINGGU',
            'Monday' => 'SENIN',
            'Tuesday' => 'SELASA',
            'Wednesday' => 'RABU',
            'Thursday' => 'KAMIS',
            'Friday' => 'JUMAT',
            'Saturday' => 'SABTU',
        ];

        $bulanIdMap = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $groupedResults = [];

        foreach ($schedules as $sch) {
            $schJm = $sch->jammulai ? substr($sch->jammulai, 0, 5) : '';
            $schJa = $sch->jamakhir ? substr($sch->jamakhir, 0, 5) : '';
            $key = $sch->tanggalperiksa . '|' . trim($sch->namadokter) . '|' . trim($sch->nmpoli) . '|' . $schJm . '|' . $schJa;
            $t4 = $firstTask4Map[$key] ?? null;

            // Fallback: jika tidak ada match slot jam persis, cari yang tanggal + dokter + poli sama
            if (!$t4) {
                $fallbackKey = $sch->tanggalperiksa . '|' . trim($sch->namadokter) . '|' . trim($sch->nmpoli);
                foreach ($firstTask4Map as $k => $val) {
                    if (str_starts_with($k, $fallbackKey)) {
                        $t4 = $val;
                        break;
                    }
                }
            }

            // Cari data pasien (utamakan dari task 4 pertama, jika tidak ada fallback ke booking pertama)
            $kodebooking = '-';
            $noBpjs = '-';
            $namaPasien = '-';

            $targetPatient = $t4 ?? ($firstBookingMap[$key] ?? null);
            if ($targetPatient) {
                $kodebooking = $targetPatient->kodebooking ?? '-';
                $noBpjs = $targetPatient->nojkn ?? '-';
                $namaPasien = $vclaimNames[$targetPatient->nojkn] ?? ($targetPatient->norm ? 'No RM: ' . $targetPatient->norm : '-');
            }

            $dt = Carbon::parse($sch->tanggalperiksa);
            $bulanUpd = (int)$dt->format('m');
            $namaHari = $daysMap[$dt->englishDayOfWeek] ?? strtoupper($dt->isoFormat('dddd'));
            $monthPeriod = $dt->format('M-y');
            $dayMonthYear = $dt->format('d-M-y');
            // Day of Periode Jadwal Dokter = tanggal akhir pekan (Hari Minggu) dari periode minggu tersebut (Senin–Minggu), format Indonesia
            $endOfWeekDt = $dt->copy()->endOfWeek(Carbon::SUNDAY);
            $dayPeriode = $endOfWeekDt->day . ' ' . ($bulanIdMap[$endOfWeekDt->month] ?? $endOfWeekDt->format('F')) . ' ' . $endOfWeekDt->year;
            $dayPeriodeSort = $endOfWeekDt->format('Y-m-d') . '|' . $sch->tanggalperiksa;

            // Menentukan jam BUKA dan TUTUP sesuai Bridging Jadwal BPJS
            $buka = null;
            $tutup = null;
            $sumberJadwal = 'BPJS HFIS';

            $keyDokter = $sch->tanggalperiksa . '|' . trim($sch->bpjs_kodedokter ?? '');
            $keyNama = $sch->tanggalperiksa . '|' . strtoupper(trim($sch->namadokter));
            $bj = $bpjsJadwalMap[$keyDokter] ?? ($bpjsJadwalMap[$keyNama] ?? null);

            if ($bj && !empty($bj->buka) && !empty($bj->tutup)) {
                $buka = $bj->buka;
                $tutup = $bj->tutup;
                $sumberJadwal = 'BPJS HFIS';
            } elseif (isset($antrolLogMap[$keyDokter])) {
                $jp = $antrolLogMap[$keyDokter];
                if (strpos($jp, '-') !== false) {
                    $parts = explode('-', $jp);
                    $buka = trim($parts[0] ?? '');
                    $tutup = trim($parts[1] ?? '');
                    $sumberJadwal = 'Antrol BPJS';
                }
            }

            // Fallback jika belum tersinkronisasi dari BPJS
            if (!$buka || !$tutup) {
                $buka = $sch->jammulai ? substr($sch->jammulai, 0, 5) : '-';
                $tutup = $sch->jamakhir ? substr($sch->jamakhir, 0, 5) : '-';
                $sumberJadwal = 'Bridging RS';
            }

            $wakturs = 'Tidak Ada';
            $kesesuaian = 'SESUAI';
            $keterangan = 'Tidak Ada Pelayanan';
            $taskidNosep = '';

            if ($t4 && $t4->jam) {
                $jamT4 = substr($t4->jam, 0, 5);
                $waktursDate = Carbon::parse($t4->tanggal ?? $sch->tanggalperiksa);
                $wakturs = $waktursDate->format('d/m/Y') . ' ' . $jamT4;

                $sepKey = ($t4->nojkn ?? '') . '|' . $sch->tanggalperiksa;
                $taskidNosep = $vclaimSeps[$sepKey]
                    ?? ($vclaimSeps[$t4->nojkn ?? ''] ?? ($t4->kodebooking ?? ''));

                if ($buka !== '-' && $tutup !== '-') {
                    try {
                        $bukaTime = Carbon::createFromTimeString($buka);
                        $bukaToleransi = (clone $bukaTime)->subMinutes(60);
                        $tutupTime = Carbon::createFromTimeString($tutup);
                        $pelayananTime = Carbon::createFromTimeString($t4->jam);

                        if ($pelayananTime->betweenIncluded($bukaToleransi, $tutupTime)) {
                            $kesesuaian = 'SESUAI';
                            $keterangan = 'Sesuai Jadwal BPJS';
                        } elseif ($pelayananTime->lt($bukaToleransi)) {
                            $kesesuaian = 'TIDAK SESUAI';
                            $keterangan = 'Mulai >60 menit sebelum buka BPJS (' . $jamT4 . ' vs ' . $buka . ')';
                        } else {
                            $kesesuaian = 'TIDAK SESUAI';
                            $keterangan = 'Mulai lewat jam tutup BPJS (' . $jamT4 . ' vs ' . $tutup . ')';
                        }
                    } catch (\Exception $e) {
                        $kesesuaian = 'SESUAI';
                        $keterangan = 'Format jam tidak standar';
                    }
                }
            }

            $dedupKey = $sch->tanggalperiksa
                . '|' . strtoupper(trim($sch->namadokter))
                . '|' . strtoupper(trim($sch->nmpoli))
                . '|' . $buka
                . '|' . $tutup;

            $t4Waktu = $t4 ? (int) ($t4->waktu ?? 0) : PHP_INT_MAX;

            $candidateRow = (object)[
                'kdppk' => $kdppk,
                'bulan_upd' => $bulanUpd,
                'nmkc' => $config['nmkc'],
                'nmppk' => $config['nmppk'],
                'namadokter' => trim($sch->namadokter),
                'nmpoli' => trim($sch->nmpoli),
                'month_periode' => $monthPeriod,
                'day_month_year' => $dayMonthYear,
                'day_periode' => $dayPeriode,
                'day_periode_sort' => $dayPeriodeSort,
                'tanggalperiksa' => $sch->tanggalperiksa,
                'nama_hari' => $namaHari,
                'buka' => $buka,
                'tutup' => $tutup,
                'sumber_jadwal' => $sumberJadwal,
                'kodebooking' => $kodebooking,
                'no_bpjs' => $noBpjs,
                'nama_pasien' => $namaPasien,
                'wakturs' => $wakturs,
                'taskid_nosep' => $taskidNosep,
                'kesesuaian' => $kesesuaian,
                'keterangan' => $keterangan,
                '_t4_waktu' => $t4Waktu,
            ];

            if (!isset($groupedResults[$dedupKey]) || $t4Waktu < $groupedResults[$dedupKey]->_t4_waktu) {
                $groupedResults[$dedupKey] = $candidateRow;
            }
        }

        $results = [];
        $totalSesuai = 0;
        $totalTidakSesuai = 0;
        $totalJadwal = count($groupedResults);

        foreach ($groupedResults as $row) {
            if ($row->kesesuaian === 'SESUAI') {
                $totalSesuai++;
            } else {
                $totalTidakSesuai++;
            }

            if ($statusFilter && $row->kesesuaian !== $statusFilter) {
                continue;
            }

            $results[] = $row;
        }

        $persenSesuai = $totalJadwal > 0 ? round(($totalSesuai / $totalJadwal) * 100, 1) : 0;

        return view($config['view'], compact(
            'results',
            'startDate',
            'endDate',
            'statusFilter',
            'dokterFilter',
            'poliFilter',
            'listDokter',
            'listPoli',
            'totalJadwal',
            'totalSesuai',
            'totalTidakSesuai',
            'persenSesuai'
        ));
    }

    public function qlkp_kesesuaian_jadwal(Request $request)
    {
        return $this->kesesuaian_jadwal_by_branch($request, 'QLKP');
    }

    public function kesesuaian_jadwal(Request $request)
    {
        return $this->kesesuaian_jadwal_by_branch($request, 'QLJ');
    }

    public function qltmg_kesesuaian_jadwal(Request $request)
    {
        return $this->kesesuaian_jadwal_by_branch($request, 'QLTMG');
    }

    public function qlkp_rekap_taskid(Request $request)
    {
        if ($request->filled('message')) {
            return $this->qlkp_TaskID($request);
        }

        // Ambil nilai start_date dan end_date dari request
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        // Validasi format tanggal jika diberikan
        if ($startDate && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
            return redirect()->back()->with('error', 'Format start date tidak valid.');
        }
        if ($endDate && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
            return redirect()->back()->with('error', 'Format end date tidak valid.');
        }

        // Jika start_date atau end_date tidak diberikan, default ke hari ini
        if (!$startDate) {
            $startDate = Carbon::now()->toDateString();
        }
        if (!$endDate) {
            $endDate = Carbon::now()->toDateString();
        }

        // Query untuk rekap data berdasarkan rentang tanggal per message (menggunakan tabel qlkp_data_taskids)
        $qlkp_TaskID = DB::table('qlkp_data_taskids')
            ->select(DB::raw('message, COUNT(*) as total'))
            ->whereBetween('tanggal', [$startDate, $endDate])
            ->groupBy('message')
            ->orderByDesc('total')
            ->get();

        // Mengirimkan data ke view
        return view('qlkp_rekap_taskid', compact('qlkp_TaskID', 'startDate', 'endDate'));
    }

    public function showJson(Request $request)
    {
        $startDate = $request->input('start_date', date('Y-m-d'));
        $endDate = $request->input('end_date', $startDate);
        $data_kodebooking = DataKodebooking::whereBetween('tanggalperiksa', [$startDate, $endDate])->get();
        return response()->json($data_kodebooking);
    }

    public function qlkp_showJson(Request $request)
    {
        $startDate = $request->input('start_date', date('Y-m-d'));
        $endDate = $request->input('end_date', $startDate);
        $qlkp_data_kodebooking = DB::table('qlkp_data_kodebooking')
            ->whereBetween('tanggalperiksa', [$startDate, $endDate])
            ->get();
        return response()->json($qlkp_data_kodebooking);
    }

    // ==================== TEMANGGUNG (QLTMG) ====================

    public function qltmg_datakodebooking(Request $request)
    {
        $startDate = Carbon::parse($request->input('start_date', date('Y-m-d')))->format('Y-m-d');
        $endDate = Carbon::parse($request->input('end_date', date('Y-m-d')))->format('Y-m-d');
        $messageFilter = $request->input('message');
        $codeFilter = $request->input('code');

        $query = DB::table('qltmg_data_kodebooking')
            ->when($messageFilter, function ($query, $messageFilter) {
                $query->where('message', 'like', "%{$messageFilter}%");
            })
            ->whereBetween('tanggalperiksa', [$startDate, $endDate]);

        if ($codeFilter !== null && $codeFilter !== '') {
            if ($codeFilter === 'error') {
                $query->whereNotIn('code', [200, 0])
                      ->whereNotNull('code');
            } else {
                $query->where('code', $codeFilter);
            }
        }

        $qltmg_data_kodebooking = $query->get();

        return view('qltmg_data_kodebooking', compact('qltmg_data_kodebooking', 'startDate', 'endDate'));
    }

    public function qltmg_rekap_kodebooking(Request $request)
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $messageFilter = $request->input('message');

        if ($startDate && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
            return redirect()->back()->with('error', 'Format start date tidak valid.');
        }
        if ($endDate && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
            return redirect()->back()->with('error', 'Format end date tidak valid.');
        }

        if (!$startDate) {
            $startDate = Carbon::now()->toDateString();
        }
        if (!$endDate) {
            $endDate = Carbon::now()->toDateString();
        }

        if ($messageFilter !== null && $messageFilter !== '') {
            $detailQuery = DB::table('qltmg_data_kodebooking')
                ->whereBetween('tanggalperiksa', [$startDate, $endDate]);

            if ($messageFilter === '__EMPTY__') {
                $detailQuery->where(function ($q) {
                    $q->whereNull('message')->orWhere('message', '');
                });
            } else {
                $detailQuery->where(DB::raw("CASE
                    WHEN message LIKE '%sudah terbit SEP%' THEN 'sudah terbit SEP'
                    WHEN message LIKE '%Rujukan untuk tanggal%' AND message LIKE '%tidak valid / masa berlaku habis%' THEN 'masa berlaku habis'
                    ELSE message
                END"), '=', $messageFilter);
            }

            $detailData = $detailQuery->get();

            return view('qltmg_rekap_kodebooking', compact('detailData', 'messageFilter', 'startDate', 'endDate'));
        }

        $data = DB::table('qltmg_data_kodebooking')
            ->select(DB::raw("CASE
                WHEN message IS NULL OR message = '' THEN '__EMPTY__'
                WHEN message LIKE '%sudah terbit SEP%' THEN 'sudah terbit SEP'
                WHEN message LIKE '%Rujukan untuk tanggal%' AND message LIKE '%tidak valid / masa berlaku habis%' THEN 'masa berlaku habis'
                ELSE message
            END as message_all"), DB::raw('count(*) as total'))
            ->whereBetween('tanggalperiksa', [$startDate, $endDate])
            ->groupBy('message_all')
            ->get();

        return view('qltmg_rekap_kodebooking', compact('data', 'startDate', 'endDate'));
    }

    public function qltmg_TaskID(Request $request)
    {
        $messageFilter = $request->input('message');
        $filterDate = $request->input('filter_date');
        $startDate = $request->input('start_date', date('Y-m-d'));
        $endDate = $request->input('end_date', date('Y-m-d'));

        $qltmg_TaskID = DB::table('qltmg_data_taskids as dt')
            ->leftJoin('qltmg_data_kodebooking as dk', 'dt.kodebooking', '=', 'dk.kodebooking')
            ->select(
                'dt.id', 'dt.kodebooking', 'dt.taskid', 'dt.waktu', 'dt.idpendaftaran', 'dt.jam', 'dt.code', 'dt.message', 'dt.tanggal', 'dt.request', 'dt.response', 'dt.reupload', 'dt.created_by', 'dt.updated_by',
                'dk.norm', 'dk.tanggalperiksa',
                'dk.namadokter', 'dk.namaunit as namapoli', 'dk.jammulai', 'dk.jamakhir'
            );

        if ($messageFilter !== null && $messageFilter !== '') {
            if ($messageFilter === '__EMPTY__') {
                $qltmg_TaskID->where(function ($q) {
                    $q->whereNull('dt.message')->orWhere('dt.message', '=', '');
                });
            } else {
                $qltmg_TaskID->where('dt.message', '=', $messageFilter);
            }
        }

        if ($filterDate) {
            $qltmg_TaskID->where('dt.tanggal', '=', $filterDate);
        } else {
            if ($startDate && $endDate) {
                $qltmg_TaskID->whereBetween('dt.tanggal', [$startDate, $endDate]);
            } elseif ($startDate) {
                $qltmg_TaskID->where('dt.tanggal', '>=', $startDate);
            } elseif ($endDate) {
                $qltmg_TaskID->where('dt.tanggal', '<=', $endDate);
            }
        }

        $qltmg_TaskID->orderBy('dt.kodebooking', 'asc')->orderBy('dt.taskid', 'asc');
        $qltmg_TaskID = $qltmg_TaskID->get()->unique('id')->values();

        $messageOptions = $this->getTaskIdMessageOptions('qltmg_data_taskids', $startDate, $endDate);

        return view('qltmg_TaskID', compact('qltmg_TaskID', 'startDate', 'endDate', 'filterDate', 'messageFilter', 'messageOptions'));
    }

    public function qltmg_rekap_taskid(Request $request)
    {
        if ($request->filled('message')) {
            return $this->qltmg_TaskID($request);
        }

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        if ($startDate && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
            return redirect()->back()->with('error', 'Format start date tidak valid.');
        }
        if ($endDate && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
            return redirect()->back()->with('error', 'Format end date tidak valid.');
        }

        if (!$startDate) {
            $startDate = Carbon::now()->toDateString();
        }
        if (!$endDate) {
            $endDate = Carbon::now()->toDateString();
        }

        $qltmg_TaskID = DB::table('qltmg_data_taskids')
            ->select(DB::raw('message, COUNT(*) as total'))
            ->whereBetween('tanggal', [$startDate, $endDate])
            ->groupBy('message')
            ->orderByDesc('total')
            ->get();

        return view('qltmg_rekap_taskid', compact('qltmg_TaskID', 'startDate', 'endDate'));
    }

    public function getPatientData(Request $request)
    {
        $date = $request->query('date'); // Ambil tanggal dari query parameter

        // Cek apakah parameter tanggal ada
        if (!$date) {
            return response()->json([
                'error' => 'Tanggal tidak ditemukan'
            ]);
        }

        // Ambil data berdasarkan tanggal untuk Kodebooking
        $data_kodebooking = DataKodebooking::select(DB::raw('message, count(*) as total'))
            ->where('tanggalperiksa', $date)
            ->groupBy('message')
            ->get();

        // Ambil data berdasarkan tanggal untuk TaskID
        $task_id_data = data_taskid::select(DB::raw('message, count(*) as total'))
            ->where('tanggal', $date)
            ->groupBy('message')
            ->get();

        // Siapkan data untuk grafik
        $labels = ['Kodebooking', 'TaskID'];
        $kodebooking_values = $data_kodebooking->pluck('total')->toArray();
        $taskid_values = $task_id_data->pluck('total')->toArray();

        // Gabungkan data Kodebooking dan TaskID
        $values = array_merge($kodebooking_values, $taskid_values);

        // Kembalikan data dalam format JSON untuk digunakan di grafik
        return response()->json([
            'labels' => $labels,
            'values' => $values,
        ]);
    }

    public function getPatientDataKulonProgo(Request $request)
    {
        $date = $request->query('date');

        if (!$date) {
            return response()->json(['error' => 'Tanggal tidak ditemukan']);
        }

        $data_kodebooking = DB::table('qlkp_data_kodebooking')
            ->select(DB::raw('message, count(*) as total'))
            ->where('tanggalperiksa', $date)
            ->groupBy('message')
            ->get();

        $task_id_data = DB::table('qlkp_data_taskids')
            ->select(DB::raw('message, count(*) as total'))
            ->where('tanggal', $date)
            ->groupBy('message')
            ->get();

        $labels = ['Kodebooking', 'TaskID'];
        $kodebooking_values = $data_kodebooking->pluck('total')->toArray();
        $taskid_values = $task_id_data->pluck('total')->toArray();
        $values = array_merge($kodebooking_values, $taskid_values);

        return response()->json([
            'labels' => $labels,
            'values' => $values,
        ]);
    }

    public function getPatientDataTemanggung(Request $request)
    {
        $date = $request->query('date');

        if (!$date) {
            return response()->json(['error' => 'Tanggal tidak ditemukan']);
        }

        $data_kodebooking = DB::table('qltmg_data_kodebooking')
            ->select(DB::raw('message, count(*) as total'))
            ->where('tanggalperiksa', $date)
            ->groupBy('message')
            ->get();

        $task_id_data = DB::table('qltmg_data_taskids')
            ->select(DB::raw('message, count(*) as total'))
            ->where('tanggal', $date)
            ->groupBy('message')
            ->get();

        $labels = ['Kodebooking', 'TaskID'];
        $kodebooking_values = $data_kodebooking->pluck('total')->toArray();
        $taskid_values = $task_id_data->pluck('total')->toArray();
        $values = array_merge($kodebooking_values, $taskid_values);

        return response()->json([
            'labels' => $labels,
            'values' => $values,
        ]);
    }

}
