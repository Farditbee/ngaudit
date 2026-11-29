@php
    $cleanHtml = function (?string $text): string {
        if (empty($text)) {
            return '-';
        }

        // Decode entities in case it was escaped (e.g. &lt;p&gt;)
        $decoded = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Replace paragraph/line breaks/list items with newlines
        $withNewlines = preg_replace('/<\s*\/\s*(p|div|li|tr|h[1-6])\s*>/i', "\n", $decoded);
        $withNewlines = preg_replace('/<\s*br\s*\/?\s*>/i', "\n", $withNewlines);

        // Strip all remaining HTML tags
        $clean = strip_tags($withNewlines);

        // Normalize multiple newlines (maksimal 2 baris baru berurutan)
        $clean = preg_replace("/\n{3,}/", "\n\n", trim($clean));

        return $clean !== '' ? nl2br(e($clean)) : '-';
    };
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tabulasi Temuan Hasil Pelaksanaan Audit - Tahap {{ $tahap }} T.A {{ $tahun }}</title>
    @vite(['resources/css/app.css'])
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm 12mm;
        }

        body {
            font-family: "Times New Roman", Times, serif;
            color: #111827;
            background: #f3f4f6;
            font-size: 9.5pt;
            line-height: 1.4;
        }

        .report-sheet {
            max-width: 297mm;
            margin: 20px auto;
            background: #ffffff;
            padding: 12mm 14mm;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
            border-radius: 6px;
        }

        .tabulasi-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
        }

        .tabulasi-table th,
        .tabulasi-table td {
            border: 1px solid #111827;
            padding: 5px 6px;
            vertical-align: top;
        }

        .tabulasi-table th {
            background-color: #f3f4f6;
            font-weight: bold;
            text-transform: uppercase;
            text-align: center;
        }

        @media print {
            body {
                background: #ffffff !important;
                font-size: 9pt;
            }

            .no-print {
                display: none !important;
            }

            .report-sheet {
                margin: 0 !important;
                padding: 0 !important;
                max-width: 100% !important;
                box-shadow: none !important;
                border-radius: 0 !important;
            }

            thead {
                display: table-header-group;
            }

            tr {
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body>
    {{-- Floating Action Bar (Hanya tampil di layar browser, tersembunyi saat dicetak) --}}
    <div class="no-print sticky top-0 z-50 flex items-center justify-between border-b border-neutral-200 bg-white/95 px-6 py-3 shadow-xs backdrop-blur font-sans">
        <div class="flex items-center gap-3">
            <span class="text-sm font-bold text-neutral-900">Pratinjau Cetak Tabulasi Temuan</span>
            <span class="rounded-md bg-blue-50 px-2.5 py-0.5 text-xs font-semibold text-blue-700">Lingkup {{ $lingkup }}</span>
            <span class="rounded-md bg-neutral-100 px-2.5 py-0.5 text-xs font-medium text-neutral-700">Total: {{ $tabulasis->count() }} Temuan</span>
        </div>
        <div class="flex items-center gap-2">
            <button
                type="button"
                onclick="window.print()"
                class="inline-flex h-9 items-center gap-2 rounded-md bg-blue-600 px-4 text-xs font-semibold text-white shadow-xs hover:bg-blue-700 focus:outline-hidden"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                    <path d="M6 9V3a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v6"/>
                    <rect x="6" y="14" width="12" height="8" rx="1"/>
                </svg>
                <span>Cetak / Simpan PDF</span>
            </button>
            <button
                type="button"
                onclick="window.close(); if (!window.closed) { window.history.back(); }"
                class="inline-flex h-9 items-center rounded-md border border-neutral-300 bg-white px-3.5 text-xs font-medium text-neutral-700 hover:bg-neutral-100"
            >
                Tutup
            </button>
        </div>
    </div>

    {{-- Lembar Cetak Tabulasi Sesuai Format SS 2 --}}
    <div class="report-sheet space-y-4">
        {{-- Baris RAHASIA di Bagian Atas Tengah --}}
        <div class="text-center text-[9pt] font-semibold tracking-widest text-neutral-500 uppercase">
            RAHASIA
        </div>

        {{-- Header: Logo & Pemkab Lampung Tengah di Kiri, Metadata di Kanan --}}
        <div class="flex items-start justify-between gap-6">
            {{-- Bagian Kiri: Logo Lampung Tengah & Nama Instansi --}}
            <div class="flex items-center gap-3">
                <img
                    src="{{ asset('images/logos/logo_lampung.png') }}"
                    alt="Logo Kabupaten Lampung Tengah"
                    class="h-16 w-auto object-contain"
                />
                <div class="font-serif leading-tight">
                    <div class="text-[10pt] font-bold uppercase tracking-wider text-neutral-800">
                        PEMERINTAH KABUPATEN
                    </div>
                    <div class="text-[12pt] font-black uppercase tracking-wider text-neutral-900 underline decoration-1 underline-offset-2">
                        LAMPUNG TENGAH
                    </div>
                </div>
            </div>

            {{-- Bagian Kanan: Blok Metadata Sesuai SS 2 --}}
            <div class="w-80 font-serif">
                <table class="w-full text-[9pt] font-bold text-neutral-900">
                    <tbody>
                        <tr>
                            <td class="w-20 py-0.5">BIDANG</td>
                            <td class="w-3 py-0.5 text-center">:</td>
                            <td class="py-0.5 uppercase">{{ strtoupper($bidangDisplay) }}</td>
                        </tr>
                        <tr>
                            <td class="py-0.5">AUDITI</td>
                            <td class="py-0.5 text-center">:</td>
                            <td class="py-0.5 uppercase">{{ strtoupper($auditiDisplay) }}</td>
                        </tr>
                        <tr>
                            <td class="py-0.5">TAHAP</td>
                            <td class="py-0.5 text-center">:</td>
                            <td class="py-0.5 uppercase">TAHAP {{ $tahap }}</td>
                        </tr>
                        <tr>
                            <td class="py-0.5">PERIODE</td>
                            <td class="py-0.5 text-center">:</td>
                            <td class="py-0.5">{{ $periodeFormatted }}</td>
                        </tr>
                    </tbody>
                </table>
                <div class="mt-1 border-b-2 border-black"></div>
            </div>
        </div>

        {{-- Judul Laporan Tengah Sesuai SS 2 --}}
        <div class="my-4 text-center">
            <h1 class="text-[11pt] font-bold uppercase tracking-wide underline decoration-1 underline-offset-3">
                TABULASI TEMUAN HASIL PELAKSANAAN AUDIT TAHAP {{ $tahap }} T.A {{ $tahun }}
            </h1>
            <p class="mt-1 text-[9pt] font-semibold text-neutral-800">
                Total - {{ $tabulasis->count() }} temuan
            </p>
        </div>

        {{-- Tabel 8 Kolom Sesuai SS 2 --}}
        <table class="tabulasi-table">
            <thead>
                <tr>
                    <th style="width: 32px;">NO</th>
                    <th style="width: 280px;">TEMUAN</th>
                    <th style="width: 75px;">KODE TEMUAN</th>
                    <th style="width: 95px;">NILAI TEMUAN</th>
                    <th style="width: 140px;">KRITERIA</th>
                    <th style="width: 140px;">SEBAB</th>
                    <th style="width: 140px;">AKIBAT</th>
                    <th style="width: 155px;">REKOMENDASI</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($tabulasis as $idx => $t)
                    <tr>
                        {{-- NO --}}
                        <td style="text-align: center; font-weight: 600;">
                            {{ $idx + 1 }}
                        </td>

                        {{-- TEMUAN --}}
                        <td class="space-y-1">
                            @if ($t->kodeTemuan)
                                <div class="font-bold text-neutral-900">
                                    ({{ $t->kodeTemuan->kode }})- {!! $cleanHtml($t->kodeTemuan->deskripsi) !!}
                                </div>
                            @endif
                            @if ($t->subKodeTemuan)
                                <div class="font-semibold text-neutral-800">
                                    {{ $t->subKodeTemuan->kode }} - {!! $cleanHtml($t->subKodeTemuan->deskripsi) !!}
                                </div>
                            @endif
                            <div class="mt-1 text-justify text-neutral-900">
                                {!! $cleanHtml($t->uraian_temuan) !!}
                            </div>
                        </td>

                        {{-- KODE TEMUAN --}}
                        <td style="text-align: center;">
                            <div class="font-bold">{{ $t->kodeTemuan?->kode ?? '-' }}</div>
                            @if ($t->subKodeTemuan)
                                <div class="text-[8pt] text-neutral-700">Sub: {{ $t->subKodeTemuan->kode }}</div>
                            @endif
                        </td>

                        {{-- NILAI TEMUAN --}}
                        <td style="text-align: right; white-space: nowrap; font-weight: 500;">
                            {{ $t->nilai_temuan && (float) $t->nilai_temuan > 0 ? 'Rp ' . number_format((float) $t->nilai_temuan, 0, ',', '.') : '-' }}
                        </td>

                        {{-- KRITERIA --}}
                        <td class="text-justify">
                            {!! $cleanHtml($t->uraian_kriteria ?: ($t->kriteria?->deskripsi ?: '-')) !!}
                        </td>

                        {{-- SEBAB --}}
                        <td class="text-justify space-y-1">
                            @if ($t->kodeSebab)
                                <div class="font-semibold text-neutral-900">
                                    ({{ $t->kodeSebab->kode }}) - {!! $cleanHtml($t->kodeSebab->deskripsi) !!}
                                </div>
                            @endif
                            @if ($t->subKodeSebab)
                                <div class="text-[8pt] font-medium text-neutral-800">
                                    ({{ $t->subKodeSebab->kode }}) - {!! $cleanHtml($t->subKodeSebab->deskripsi) !!}
                                </div>
                            @endif
                            @if (! empty($t->uraian_sebab))
                                <div class="text-neutral-900">
                                    {!! $cleanHtml($t->uraian_sebab) !!}
                                </div>
                            @endif
                        </td>

                        {{-- AKIBAT --}}
                        <td class="text-justify space-y-1">
                            @if ($t->kodeAkibat)
                                <div class="font-semibold text-neutral-900">
                                    ({{ $t->kodeAkibat->kode }}) - {!! $cleanHtml($t->kodeAkibat->deskripsi) !!}
                                </div>
                            @endif
                            @if ($t->subKodeAkibat)
                                <div class="text-[8pt] font-medium text-neutral-800">
                                    ({{ $t->subKodeAkibat->kode }}) - {!! $cleanHtml($t->subKodeAkibat->deskripsi) !!}
                                </div>
                            @endif
                            @if (! empty($t->uraian_akibat))
                                <div class="text-neutral-900">
                                    {!! $cleanHtml($t->uraian_akibat) !!}
                                </div>
                            @endif
                        </td>

                        {{-- REKOMENDASI --}}
                        <td class="text-justify space-y-1">
                            @if ($t->kodeRekomendasi)
                                <div class="font-semibold text-neutral-900">
                                    ({{ $t->kodeRekomendasi->kode }}) - {!! $cleanHtml($t->kodeRekomendasi->deskripsi) !!}
                                </div>
                            @endif
                            @if ($t->subKodeRekomendasi)
                                <div class="text-[8pt] font-medium text-neutral-800">
                                    ({{ $t->subKodeRekomendasi->kode }}) - {!! $cleanHtml($t->subKodeRekomendasi->deskripsi) !!}
                                </div>
                            @endif
                            @if (! empty($t->uraian_rekomendasi))
                                <div class="text-neutral-900">
                                    {!! $cleanHtml($t->uraian_rekomendasi) !!}
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 20px;" class="italic text-neutral-500">
                            Tidak ada data temuan audit yang sesuai dengan kriteria yang dipilih.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>
</html>
