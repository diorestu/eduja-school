<?php

namespace App\Helpers;

class MenuHelper
{
    public static function menuDefinitions(): array
    {
        return [
            [
                'icon' => 'dashboard',
                'name' => 'Dashboard',
                'path' => '/dashboard',
            ],
            [
                'icon' => 'tables',
                'name' => 'Sekolah Aktif',
                'path' => '/superadmin/schools',
                'roles' => ['super_admin'],
            ],
            [
                'icon' => 'ecommerce',
                'name' => 'Pembayaran Langganan',
                'path' => '/superadmin/subscriptions',
                'roles' => ['super_admin'],
            ],
            [
                'icon' => 'user-profile',
                'name' => 'Kesiswaan',
                'subItems' => [
                    ['name' => 'Tahun Akademik', 'path' => '/akademik', 'permission' => 'academic_years.view', 'roles' => ['super_admin', 'kepsek', 'wakasek', 'tu', 'staf_tu'], 'pro' => false],
                    ['name' => 'Data Kelas', 'path' => '/kelas', 'permission' => 'classes.view', 'roles' => ['super_admin', 'kepsek', 'wakasek', 'tu', 'staf_tu'], 'pro' => false],
                    ['name' => 'Data Murid', 'path' => '/siswa', 'permission' => 'students.view', 'roles' => ['super_admin', 'kepsek', 'wakasek', 'tu', 'staf_tu'], 'pro' => false],
                    ['name' => 'Data GTK (Guru/Staf)', 'path' => '/guru', 'permission' => 'teachers.view', 'roles' => ['super_admin', 'staf_tu'], 'pro' => false],
                    ['name' => 'Struktur Organisasi', 'path' => '/struktur', 'permission' => 'organization.view', 'roles' => ['super_admin', 'staf_tu'], 'pro' => false],
                    ['name' => 'Presensi Murid', 'path' => '/presensi/siswa', 'permission' => 'student_attendance.view', 'roles' => ['super_admin', 'kepsek', 'pic_sekolah', 'wakasek', 'tu', 'staf_tu'], 'pro' => false],
                    ['name' => 'Presensi GTK', 'path' => '/presensi/gtk', 'permission' => 'teacher_attendance.view', 'roles' => ['super_admin', 'kepsek', 'pic_sekolah', 'wakasek', 'tu', 'staf_tu'], 'pro' => false],
                ],
            ],
            [
                'icon' => 'ecommerce',
                'name' => 'Keuangan SPP',
                'subItems' => [
                    ['name' => 'Tarif Biaya', 'path' => '/spp/tarif', 'permission' => 'spp.tariffs', 'roles' => ['super_admin', 'kepsek'], 'pro' => false],
                    ['name' => 'Transaksi SPP', 'path' => '/spp/transaksi', 'permission' => 'spp.transactions', 'roles' => ['super_admin', 'kepsek'], 'pro' => false],
                    ['name' => 'Laporan SPP', 'path' => '/spp/laporan', 'permission' => 'spp.reports', 'roles' => ['super_admin', 'kepsek'], 'pro' => false],
                    ['name' => 'Tabungan Murid', 'path' => '/tabungan', 'permission' => 'student_savings.view', 'roles' => ['super_admin', 'kepsek'], 'pro' => false],
                ],
            ],
            [
                'icon' => 'forms',
                'name' => 'Keuangan BOS & BKU',
                'subItems' => [
                    ['name' => 'Anggaran RKAS', 'path' => '/bos/anggaran', 'permission' => 'bos.budgets', 'roles' => ['super_admin', 'kepsek'], 'pro' => false],
                    ['name' => 'Pencatatan Belanja', 'path' => '/bos/belanja', 'permission' => 'bos.expenses', 'roles' => ['super_admin', 'kepsek'], 'pro' => false],
                    ['name' => 'Buku Kas Umum', 'path' => '/bos/bku', 'permission' => 'bos.ledger', 'roles' => ['super_admin', 'kepsek'], 'pro' => false],
                ],
            ],
            [
                'icon' => 'charts',
                'name' => 'Eksekutif',
                'subItems' => [
                    ['name' => 'Dashboard Dinas', 'path' => '/dinas', 'permission' => 'executive.district', 'roles' => ['dinas'], 'pro' => false],
                    ['name' => 'Dashboard Yayasan', 'path' => '/yayasan', 'permission' => 'executive.foundation', 'roles' => ['yayasan'], 'pro' => false],
                ],
            ],
            [
                'icon' => 'tables',
                'name' => 'Akademik Lanjutan',
                'subItems' => [
                    ['name' => 'Jurusan', 'path' => '/academic/departments', 'permission' => 'academic.departments', 'roles' => ['super_admin', 'kepsek', 'wakasek', 'tu', 'staf_tu'], 'pro' => false],
                    ['name' => 'Kenaikan Kelas', 'path' => '/academic/promotion', 'permission' => 'academic.promotion', 'roles' => ['super_admin', 'kepsek', 'wakasek', 'tu', 'staf_tu', 'wali_kelas'], 'pro' => false],
                    ['name' => 'Kelulusan', 'path' => '/academic/graduation', 'permission' => 'academic.graduation', 'roles' => ['super_admin', 'kepsek', 'wakasek', 'tu', 'staf_tu', 'wali_kelas'], 'pro' => false],
                    ['name' => 'Alumni', 'path' => '/alumni', 'permission' => 'academic.alumni', 'roles' => ['super_admin', 'kepsek', 'wakasek', 'tu', 'staf_tu', 'alumni'], 'pro' => false],
                    ['name' => 'Mata Pelajaran', 'path' => '/academic/subjects', 'permission' => 'academic.kbm', 'roles' => ['super_admin', 'kepsek', 'wakasek', 'tu', 'staf_tu', 'wali_kelas', 'guru'], 'pro' => false],
                    ['name' => 'Jadwal Pelajaran', 'path' => '/academic/schedules', 'permission' => 'academic.kbm', 'roles' => ['super_admin', 'kepsek', 'wakasek', 'tu', 'staf_tu', 'wali_kelas', 'guru'], 'pro' => false],
                    ['name' => 'Jurnal Mengajar', 'path' => '/academic/journals', 'permission' => 'academic.kbm', 'roles' => ['super_admin', 'kepsek', 'wakasek', 'tu', 'staf_tu', 'wali_kelas', 'guru'], 'pro' => false],
                    ['name' => 'Nilai & Rapor', 'path' => '/academic/grades', 'permission' => 'academic.kbm', 'roles' => ['super_admin', 'kepsek', 'wakasek', 'tu', 'staf_tu', 'wali_kelas', 'guru'], 'pro' => false],
                ],
            ],
            [
                'icon' => 'ecommerce',
                'name' => 'Finance Foundation',
                'subItems' => [
                    ['name' => 'Rekening & Wallet', 'path' => '/finance/accounts', 'permission' => 'finance.accounts', 'roles' => ['super_admin'], 'pro' => false],
                    ['name' => 'Dompet Virtual', 'path' => '/finance/virtual-wallets', 'permission' => 'finance.virtual_wallets', 'roles' => ['super_admin'], 'pro' => false],
                    ['name' => 'Jenis Pemasukan', 'path' => '/finance/income-types', 'permission' => 'finance.income_types', 'roles' => ['super_admin'], 'pro' => false],
                    ['name' => 'Jenis Pengeluaran', 'path' => '/finance/expense-types', 'permission' => 'finance.expense_types', 'roles' => ['super_admin'], 'pro' => false],
                    ['name' => 'Alokasi Dana', 'path' => '/finance/allocations', 'permission' => 'finance.allocations', 'roles' => ['super_admin'], 'pro' => false],
                    ['name' => 'Tahun Anggaran', 'path' => '/finance/budget-years', 'permission' => 'finance.budget_years', 'roles' => ['super_admin'], 'pro' => false],
                    ['name' => 'Anggaran', 'path' => '/finance/budgets', 'permission' => 'finance.budgets', 'roles' => ['super_admin'], 'pro' => false],
                    ['name' => 'Approval', 'path' => '/finance/approvals', 'permission' => 'finance.approvals', 'roles' => ['super_admin', 'kepsek'], 'pro' => false],
                    ['name' => 'Tagihan Komite', 'path' => '/finance/billing', 'permission' => 'finance.billing', 'roles' => ['super_admin'], 'pro' => false],
                    ['name' => 'Tutup Buku', 'path' => '/finance/closing', 'permission' => 'finance.closing', 'roles' => ['super_admin'], 'pro' => false],
                    ['name' => 'Ledger Finance', 'path' => '/finance/ledger', 'permission' => 'finance.ledger', 'roles' => ['super_admin'], 'pro' => false],
                    ['name' => 'Laporan Finance', 'path' => '/finance/reports', 'permission' => 'finance.reports', 'roles' => ['super_admin'], 'pro' => false],
                ],
            ],
            [
                'icon' => 'ecommerce',
                'name' => 'Master Data Keuangan',
                'subItems' => [
                    ['name' => 'Rekening Sekolah', 'path' => '/finance/accounts', 'permission' => 'finance.accounts', 'roles' => ['bendahara'], 'pro' => false],
                    ['name' => 'Dompet Virtual', 'path' => '/finance/virtual-wallets', 'permission' => 'finance.virtual_wallets', 'roles' => ['bendahara'], 'pro' => false],
                    ['name' => 'Jenis Pemasukan', 'path' => '/finance/income-types', 'permission' => 'finance.income_types', 'roles' => ['bendahara'], 'pro' => false],
                    ['name' => 'BOS', 'path' => '/bos/anggaran', 'permission' => 'bos.budgets', 'roles' => ['bendahara'], 'pro' => false],
                    ['name' => 'Jenis Pengeluaran', 'path' => '/finance/expense-types', 'permission' => 'finance.expense_types', 'roles' => ['bendahara'], 'pro' => false],
                ],
            ],
            [
                'icon' => 'forms',
                'name' => 'Perencanaan Anggaran',
                'subItems' => [
                    ['name' => 'Tahun Anggaran', 'path' => '/finance/budget-years', 'permission' => 'finance.budget_years', 'roles' => ['bendahara'], 'pro' => false],
                    ['name' => 'Susun Anggaran', 'path' => '/finance/budgets', 'permission' => 'finance.budgets', 'roles' => ['bendahara'], 'pro' => false],
                    ['name' => 'Revisi Anggaran', 'path' => '/finance/budgets/revisions', 'permission' => 'finance.budgets', 'roles' => ['bendahara'], 'pro' => false],
                ],
            ],
            ['icon' => 'tables', 'name' => 'Tagihan', 'subItems' => [['name' => 'Tagihan', 'path' => '/finance/billing', 'permission' => 'finance.billing', 'roles' => ['bendahara'], 'pro' => false]]],
            ['icon' => 'tables', 'name' => 'Tunggakan Siswa', 'path' => '/finance/arrears', 'permission' => 'finance.arrears', 'roles' => ['bendahara', 'teller']],
            [
                'icon' => 'ecommerce',
                'name' => 'Pemasukan',
                'subItems' => [
                    ['name' => 'Komite', 'path' => '/spp/transaksi?category=komite', 'permission' => 'spp.transactions', 'roles' => ['bendahara'], 'pro' => false],
                    ['name' => 'BOS', 'path' => '/spp/transaksi?category=bos', 'permission' => 'spp.transactions', 'roles' => ['bendahara'], 'pro' => false],
                    ['name' => 'Hibah', 'path' => '/spp/transaksi?category=hibah', 'permission' => 'spp.transactions', 'roles' => ['bendahara'], 'pro' => false],
                    ['name' => 'Lainnya', 'path' => '/spp/transaksi?category=lainnya', 'permission' => 'spp.transactions', 'roles' => ['bendahara'], 'pro' => false],
                ],
            ],
            ['icon' => 'forms', 'name' => 'Pengeluaran', 'subItems' => [['name' => 'Pengeluaran', 'path' => '/bos/belanja', 'permission' => 'bos.expenses', 'roles' => ['bendahara'], 'pro' => false]]],
            ['icon' => 'forms', 'name' => 'Approval', 'subItems' => [['name' => 'Approval', 'path' => '/finance/approvals', 'permission' => 'finance.approvals', 'roles' => ['bendahara', 'kepsek'], 'pro' => false]]],
            ['icon' => 'forms', 'name' => 'Approval Tunggakan', 'path' => '/finance/approvals?type=payment', 'permission' => 'finance.approvals', 'roles' => ['bendahara', 'teller']],
            ['icon' => 'charts', 'name' => 'Laporan', 'subItems' => [['name' => 'Laporan', 'path' => '/finance/reports', 'permission' => 'finance.reports', 'roles' => ['bendahara'], 'pro' => false]]],
            ['icon' => 'forms', 'name' => 'Tutup Buku', 'subItems' => [
                ['name' => 'Tutup Buku Komite', 'path' => '/finance/closing?tab=komite', 'permission' => 'finance.closing', 'roles' => ['bendahara'], 'pro' => false],
                ['name' => 'Tutup Buku BOS', 'path' => '/finance/closing?tab=bos', 'permission' => 'finance.closing', 'roles' => ['bendahara'], 'pro' => false],
            ]],
            [
                'icon' => 'calendar',
                'name' => 'Absensi & Komunikasi',
                'subItems' => [
                    ['name' => 'Permohonan Izin', 'path' => '/attendance/requests', 'permission' => 'attendance.requests', 'roles' => ['super_admin', 'kepsek', 'wakasek', 'tu', 'staf_tu', 'guru', 'wali_kelas', 'tendik', 'siswa', 'orang_tua', 'wali_murid'], 'pro' => false],
                    ['name' => 'RFID Sync', 'path' => '/attendance/rfid-sync', 'permission' => 'attendance.rfid', 'roles' => ['super_admin', 'kepsek', 'pic_sekolah', 'wakasek', 'tu', 'staf_tu', 'guru', 'wali_kelas'], 'pro' => false],
                    ['name' => 'Pengumuman', 'path' => '/announcements', 'permission' => 'announcements.view', 'roles' => ['super_admin', 'kepsek', 'wakasek', 'tu', 'staf_tu', 'guru', 'wali_kelas', 'tendik', 'siswa', 'orang_tua', 'wali_murid', 'alumni'], 'pro' => false],
                    ['name' => 'AI Assistant', 'path' => '/ai', 'permission' => 'ai.use', 'roles' => ['super_admin', 'kepsek', 'wakasek', 'tu', 'staf_tu', 'guru', 'wali_kelas', 'siswa'], 'pro' => false],
                ],
            ],
            [
                'icon' => 'pages',
                'name' => 'Portal',
                'subItems' => [
                    ['name' => 'Portal Guru', 'path' => '/portal/guru', 'permission' => 'portal.teacher', 'roles' => ['super_admin', 'guru', 'wali_kelas', 'kepsek'], 'pro' => false],
                    ['name' => 'Portal Murid', 'path' => '/portal/siswa', 'permission' => 'portal.student', 'roles' => ['super_admin', 'siswa'], 'pro' => false],
                    ['name' => 'Portal Orang Tua', 'path' => '/portal/orang-tua', 'permission' => 'portal.parent', 'roles' => ['super_admin', 'orang_tua'], 'pro' => false],
                ],
            ],
            ['icon' => 'pages', 'name' => 'Materi Belajar', 'path' => '/materials', 'roles' => ['super_admin', 'kepsek', 'wakasek', 'tu', 'staf_tu', 'guru', 'wali_kelas', 'siswa']],
            ['icon' => 'user-profile', 'name' => 'Pengajuan Pindah Siswa', 'path' => '/student-transfer-requests', 'roles' => ['super_admin', 'kepsek', 'wakasek', 'tu', 'staf_tu']],
            ['icon' => 'authentication', 'name' => 'Izin Keuangan Orang Tua', 'path' => '/settings/guardian-finance', 'roles' => ['super_admin', 'kepsek']],
            [
                'icon' => 'authentication',
                'name' => 'Permission',
                'path' => '/settings/permissions',
                'roles' => ['super_admin', 'kepsek'],
            ],
            [
                'icon' => 'authentication',
                'name' => 'Kode Registrasi Sekolah',
                'path' => '/settings/registration-code',
                'roles' => ['super_admin', 'kepsek', 'pic_sekolah'],
            ],
            [
                'icon' => 'authentication',
                'name' => 'Izin Keuangan Dinas',
                'path' => '/settings/dinas-access',
                'roles' => ['super_admin', 'kepsek'],
            ],
        ];
    }

    public static function getMainNavItems(): array
    {
        $user = auth()->user();

        if (! $user) {
            return [];
        }

        $permissionService = app(\App\Services\PermissionService::class);
        $visibleItems = [];

        foreach (self::menuDefinitions() as $item) {
            if ($item['name'] === 'Dashboard') {
                if ($user->role === 'super_admin') {
                    $item['path'] = '/superadmin';
                }
                $visibleItems[] = $item;

                continue;
            }

            if (str_starts_with($item['path'] ?? '', '/superadmin')) {
                if ($user->role === 'super_admin') {
                    $visibleItems[] = $item;
                }

                continue;
            }

            if (isset($item['subItems'])) {
                $item['subItems'] = array_values(array_filter(
                    $item['subItems'],
                    fn (array $subItem) => $permissionService->can(
                        $user,
                        $subItem['permission'],
                        $subItem['roles'] ?? [],
                    ),
                ));

                if (! empty($item['subItems'])) {
                    if (($user->hasRole('bendahara') || ($item['name'] === ($item['subItems'][0]['name'] ?? null))) && count($item['subItems']) === 1) {
                        $onlySubItem = $item['subItems'][0];
                        $item['path'] = $onlySubItem['path'];
                        unset($item['subItems']);
                    }

                    $visibleItems[] = $item;
                }

                continue;
            }

            if ($user->hasRole($item['roles'] ?? [])) {
                $visibleItems[] = $item;
            }
        }

        return $visibleItems;
    }

    public static function permissionCatalog(): array
    {
        return array_values(array_filter(array_map(function (array $item) {
            if (empty($item['subItems'])) {
                return null;
            }

            return [
                'name' => $item['name'],
                'icon' => $item['icon'],
                'items' => array_map(fn (array $subItem) => [
                    'name' => $subItem['name'],
                    'permission' => $subItem['permission'],
                    'roles' => $subItem['roles'] ?? [],
                ], $item['subItems']),
            ];
        }, self::menuDefinitions())));
    }

    public static function getOthersItems()
    {
        return [];
    }

    public static function getMenuGroups()
    {
        return [
            [
                'title' => 'Menu',
                'items' => self::getMainNavItems(),
            ],
        ];
    }

    public static function isActive($path)
    {
        return request()->is(ltrim($path, '/'));
    }

    public static function getIconSvg($iconName)
    {
        $icons = [
            'dashboard' => '<i class="bx bxs-grid-alt text-xl"></i>',
            'ai-assistant' => '<i class="bx bx-bot text-xl"></i>',
            'ecommerce' => '<i class="bx bxs-wallet text-xl"></i>',
            'calendar' => '<i class="bx bxs-calendar text-xl"></i>',
            'user-profile' => '<i class="bx bxs-group text-xl"></i>',
            'task' => '<i class="bx bx-list-check text-xl"></i>',
            'forms' => '<i class="bx bxs-file-doc text-xl"></i>',
            'tables' => '<i class="bx bx-table text-xl"></i>',
            'pages' => '<i class="bx bxs-copy text-xl"></i>',
            'charts' => '<i class="bx bxs-chart text-xl"></i>',
            'ui-elements' => '<i class="bx bxs-component text-xl"></i>',
            'authentication' => '<i class="bx bxs-lock-alt text-xl"></i>',
            'chat' => '<i class="bx bxs-chat text-xl"></i>',
            'support-ticket' => '<i class="bx bxs-help-circle text-xl"></i>',
            'email' => '<i class="bx bxs-envelope text-xl"></i>',
        ];

        return $icons[$iconName] ?? '<i class="bx bx-star text-xl"></i>';
    }
}
