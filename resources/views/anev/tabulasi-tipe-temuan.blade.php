<x-admin-layout :breadcrumbs="['Anev', $lingkup, 'Tabulasi Per Tipe Temuan']">
    <x-slot:title>Anev Tabulasi Per Tipe Temuan — {{ $lingkup }}</x-slot:title>

    <div
        class="space-y-6"
        x-data="{
            activeTahap: {{ $activeTahap }},
            lingkup: @js($lingkup),
            tahap1: @js($tahap1),
            tahap2: @js($tahap2),
            selectedSatker: null,
            hoveredSlice: null,
            _slices: [],
            setHovered(key) {
                if (this.hoveredSlice !== key) {
                    this.hoveredSlice = key;
                    this.drawChart();
                }
            },
            handleCanvasMouseMove(event) {
                const canvas = this.$refs.chartCanvas;
                if (!canvas) return;

                const rect = canvas.getBoundingClientRect();
                const scaleX = 400 / rect.width;
                const scaleY = 260 / rect.height;
                const mouseX = (event.clientX - rect.left) * scaleX;
                const mouseY = (event.clientY - rect.top) * scaleY;
                const x0 = 200;
                const y0 = 120;
                const dx = mouseX - x0;
                const dy = mouseY - y0;
                const outerDistance = Math.pow(dx / 121, 2) + Math.pow(dy / 114, 2);
                const innerDistance = Math.pow(dx / 50, 2) + Math.pow(dy / 44, 2);

                if (outerDistance <= 1.2 && innerDistance >= 0.8) {
                    let angle = Math.atan2(dy, dx);
                    if (angle < -Math.PI / 2) angle += 2 * Math.PI;
                    const slice = (this._slices || []).find(item => angle >= item.start && angle < item.end);
                    if (slice && slice.val > 0) {
                        this.setHovered(slice.key);
                        canvas.style.cursor = 'pointer';
                        return;
                    }
                }

                this.setHovered(null);
                canvas.style.cursor = 'default';
            },
            get currentData() {
                return this.activeTahap === 1 ? this.tahap1 : this.tahap2;
            },
            get chartData() {
                const rows = this.currentData.rows || [];
                const getValue = (type) => {
                    const row = rows.find(item => (item.tipe_temuan || '').toLowerCase() === type.toLowerCase());
                    return row ? (parseInt(row.total, 10) || 0) : 0;
                };
                const baru = getValue('Baru');
                const berulang = getValue('Berulang');
                const menonjol = getValue('Menonjol');
                const total = baru + berulang + menonjol;

                return {
                    total,
                    items: [
                        { key: 'Baru', label: 'BARU', val: baru, color: '#38bdf8', dark: '#0284c7', badgeClass: 'bg-sky-500' },
                        { key: 'Berulang', label: 'BERULANG', val: berulang, color: '#34d399', dark: '#059669', badgeClass: 'bg-emerald-500' },
                        { key: 'Menonjol', label: 'MENONJOL', val: menonjol, color: '#a78bfa', dark: '#7c3aed', badgeClass: 'bg-purple-500' },
                    ].map(item => ({
                        ...item,
                        pct: total > 0 ? ((item.val / total) * 100).toFixed(1) : '0.0',
                    })),
                };
            },
            drawChart() {
                const canvas = this.$refs.chartCanvas;
                if (!canvas) return;
                const context = canvas.getContext('2d');
                if (!context) return;

                const devicePixelRatio = window.devicePixelRatio || 1;
                const width = 400;
                const height = 260;
                canvas.width = width * devicePixelRatio;
                canvas.height = height * devicePixelRatio;
                canvas.style.width = width + 'px';
                canvas.style.height = height + 'px';
                context.resetTransform();
                context.scale(devicePixelRatio, devicePixelRatio);
                context.clearRect(0, 0, width, height);

                const data = this.chartData;
                let currentAngle = -Math.PI / 2;
                const slices = data.items.map(item => {
                    const fraction = data.total > 0 ? item.val / data.total : 1 / data.items.length;
                    const start = currentAngle;
                    const end = currentAngle + fraction * 2 * Math.PI;
                    currentAngle = end;
                    return { ...item, fraction, start, end, mid: (start + end) / 2 };
                });
                this._slices = slices;

                const centerX = width / 2;
                const centerY = 120;
                const outerRadiusX = 105;
                const outerRadiusY = 95;
                const innerRadiusX = 58;
                const innerRadiusY = 52;
                const depth = 7;
                const sliceData = slices.map(slice => {
                    const isHovered = this.hoveredSlice === slice.key && slice.val > 0;
                    const push = isHovered ? 14 : 0;
                    return {
                        ...slice,
                        isHovered,
                        offsetX: Math.cos(slice.mid) * push,
                        offsetY: Math.sin(slice.mid) * push * 0.9,
                        lift: isHovered ? 5 : 0,
                    };
                });

                context.save();
                context.beginPath();
                context.ellipse(centerX, centerY + depth + 6, outerRadiusX * 0.98, outerRadiusY * 0.95, 0, 0, Math.PI * 2);
                context.fillStyle = 'rgba(0, 0, 0, 0.07)';
                context.fill();
                context.restore();

                const hoveredSlice = sliceData.find(slice => slice.isHovered);
                if (hoveredSlice) {
                    context.save();
                    context.beginPath();
                    context.ellipse(centerX + hoveredSlice.offsetX * 1.15, centerY + hoveredSlice.offsetY * 1.15 + depth + 9, 30, 24, hoveredSlice.mid, 0, Math.PI * 2);
                    context.fillStyle = 'rgba(0, 0, 0, 0.2)';
                    context.fill();
                    context.restore();
                }

                const drawExtrusion = (slice) => {
                    if (slice.fraction <= 0) return;
                    for (let layer = depth + slice.lift; layer >= 1; layer -= 1) {
                        context.beginPath();
                        context.ellipse(centerX + slice.offsetX, centerY + slice.offsetY - slice.lift + layer, outerRadiusX, outerRadiusY, 0, slice.start, slice.end);
                        context.ellipse(centerX + slice.offsetX, centerY + slice.offsetY - slice.lift + layer, innerRadiusX, innerRadiusY, 0, slice.end, slice.start, true);
                        context.closePath();
                        context.fillStyle = slice.dark;
                        context.fill();
                    }
                };
                const drawTop = (slice) => {
                    if (slice.fraction <= 0) return;
                    context.save();
                    if (slice.isHovered) {
                        context.shadowColor = slice.color;
                        context.shadowBlur = 10;
                    }
                    const scale = slice.isHovered ? 1.03 : 1;
                    context.beginPath();
                    context.ellipse(centerX + slice.offsetX, centerY + slice.offsetY - slice.lift, outerRadiusX * scale, outerRadiusY * scale, 0, slice.start, slice.end);
                    context.ellipse(centerX + slice.offsetX, centerY + slice.offsetY - slice.lift, innerRadiusX * (slice.isHovered ? 0.97 : 1), innerRadiusY * (slice.isHovered ? 0.97 : 1), 0, slice.end, slice.start, true);
                    context.closePath();
                    context.fillStyle = slice.color;
                    context.fill();
                    context.strokeStyle = '#ffffff';
                    context.lineWidth = slice.isHovered ? 3 : 2;
                    context.stroke();
                    context.restore();
                };

                sliceData.filter(slice => !slice.isHovered).forEach(drawExtrusion);
                sliceData.filter(slice => slice.isHovered).forEach(drawExtrusion);
                sliceData.filter(slice => !slice.isHovered).forEach(drawTop);
                sliceData.filter(slice => slice.isHovered).forEach(drawTop);

                sliceData.forEach(slice => {
                    if (slice.val <= 0 || slice.fraction <= 0.04) return;
                    context.save();
                    context.shadowColor = 'rgba(0, 0, 0, 0.85)';
                    context.shadowBlur = slice.isHovered ? 6 : 4;
                    context.fillStyle = '#ffffff';
                    context.font = slice.isHovered ? 'bold 16px sans-serif' : 'bold 14px sans-serif';
                    context.textAlign = 'center';
                    context.textBaseline = 'middle';
                    context.fillText(slice.val, centerX + (outerRadiusX + innerRadiusX) / 2 * Math.cos(slice.mid) + slice.offsetX, centerY + (outerRadiusY + innerRadiusY) / 2 * Math.sin(slice.mid) + slice.offsetY - slice.lift);
                    context.restore();
                });

                const isDark = document.documentElement.classList.contains('dark');
                context.save();
                context.beginPath();
                context.ellipse(centerX, centerY, innerRadiusX * 0.88, innerRadiusY * 0.88, 0, 0, Math.PI * 2);
                context.fillStyle = isDark ? '#171717' : '#ffffff';
                context.shadowColor = 'rgba(0, 0, 0, 0.15)';
                context.shadowBlur = 6;
                context.fill();
                context.strokeStyle = isDark ? '#404040' : '#e2e8f0';
                context.lineWidth = 1.5;
                context.stroke();
                context.textAlign = 'center';
                if (hoveredSlice && hoveredSlice.val > 0) {
                    context.fillStyle = hoveredSlice.color;
                    context.font = 'bold 8px sans-serif';
                    context.fillText(hoveredSlice.label, centerX, centerY - 11);
                    context.fillStyle = isDark ? '#ffffff' : '#0f172a';
                    context.font = 'bold 20px sans-serif';
                    context.fillText(hoveredSlice.val, centerX, centerY + 6);
                    context.fillStyle = isDark ? '#a3a3a3' : '#64748b';
                    context.font = 'bold 9px sans-serif';
                    context.fillText(hoveredSlice.pct + '% TEMUAN', centerX, centerY + 20);
                } else {
                    context.fillStyle = isDark ? '#a3a3a3' : '#64748b';
                    context.font = 'bold 8px sans-serif';
                    context.fillText('TOTAL', centerX, centerY - 10);
                    context.fillStyle = isDark ? '#ffffff' : '#0f172a';
                    context.font = 'bold 18px sans-serif';
                    context.fillText(data.total, centerX, centerY + 6);
                    context.fillStyle = isDark ? '#a3a3a3' : '#64748b';
                    context.font = 'bold 8px sans-serif';
                    context.fillText('TEMUAN', centerX, centerY + 19);
                }
                context.restore();
            },
            buildTraceUrl(satker, tipeTemuan = null, subUnit = null, status = null) {
                const params = new URLSearchParams();
                params.set('tahap', this.activeTahap);
                if (satker && satker !== 'Semua') params.set('satker', satker);
                if (tipeTemuan && tipeTemuan !== 'Semua') params.set('tipe_temuan', tipeTemuan);
                if (subUnit && subUnit !== 'Unit Induk') params.set('sub_unit', subUnit);
                if (status && status !== 'Semua') params.set('status_tinjut', status);

                const dari = @js($filters['dari'] ?? '');
                const sampai = @js($filters['sampai'] ?? '');
                const jenisAudit = @js($filters['jenis_audit'] ?? '');
                if (dari) params.set('dari', dari);
                if (sampai) params.set('sampai', sampai);
                if (jenisAudit && jenisAudit !== 'Semua') params.set('jenis_audit', jenisAudit);

                const base = '{{ url('/trace_anev_data_temuan_') }}' + this.lingkup.toLowerCase();
                return base + '?' + params.toString();
            },
        }"
        x-init="
            $nextTick(() => drawChart());
            $watch('activeTahap', () => $nextTick(() => drawChart()));
            $watch('currentData', () => $nextTick(() => drawChart()));
        "
    >
        <div class="rounded-xl border border-neutral-200 bg-white p-6 shadow-2xs dark:border-neutral-800 dark:bg-neutral-950">
            <h3 class="border-b border-neutral-200 pb-3 text-sm font-semibold text-neutral-800 dark:border-neutral-800 dark:text-neutral-200">
                Filter Data
            </h3>

            <form method="GET" action="{{ url()->current() }}" class="mt-4">
                <input type="hidden" name="tahap" :value="activeTahap" />

                <div class="flex flex-wrap items-end gap-4">
                    <div class="w-full sm:w-44">
                        <label for="filter_dari" class="mb-1 block text-xs font-medium text-neutral-700 dark:text-neutral-300">Dari</label>
                        <input id="filter_dari" name="dari" type="date" value="{{ $filters['dari'] ?? '' }}" class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-xs dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200" />
                    </div>
                    <div class="w-full sm:w-44">
                        <label for="filter_sampai" class="mb-1 block text-xs font-medium text-neutral-700 dark:text-neutral-300">Sampai</label>
                        <input id="filter_sampai" name="sampai" type="date" value="{{ $filters['sampai'] ?? '' }}" class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-xs dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200" />
                    </div>
                    <div class="w-full sm:w-56">
                        <label for="filter_jenis_audit" class="mb-1 block text-xs font-medium text-neutral-700 dark:text-neutral-300">Audit</label>
                        <select id="filter_jenis_audit" name="jenis_audit" class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-xs dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200">
                            <option value="">Semua</option>
                            <option value="Audit Kinerja" @selected(($filters['jenis_audit'] ?? '') === 'Audit Kinerja')>Audit Kinerja</option>
                            <option value="Audit PNBP" @selected(($filters['jenis_audit'] ?? '') === 'Audit PNBP')>Audit PNBP</option>
                            <option value="Audit Tujuan Tertentu" @selected(($filters['jenis_audit'] ?? '') === 'Audit Tujuan Tertentu')>Audit Tujuan Tertentu</option>
                        </select>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="submit" class="inline-flex items-center rounded-lg bg-sky-600 px-4 py-2 text-xs font-semibold text-white hover:bg-sky-700">Filter</button>
                        @if (! empty($filters['dari']) || ! empty($filters['sampai']) || ! empty($filters['jenis_audit']))
                            <a href="{{ url()->current() }}" class="inline-flex items-center rounded-lg bg-neutral-100 px-4 py-2 text-xs font-semibold text-neutral-700 hover:bg-neutral-200 dark:bg-neutral-800 dark:text-neutral-300">Reset</a>
                        @endif
                    </div>
                </div>
            </form>
        </div>

        <div class="rounded-xl border border-neutral-200 bg-white p-6 shadow-2xs dark:border-neutral-800 dark:bg-neutral-950">
            <div class="flex items-center gap-2 border-b border-neutral-200 pb-4 dark:border-neutral-800">
                @foreach ([1 => 'PER TIPE TEMUAN TAHAP 1', 2 => 'PER TIPE TEMUAN TAHAP 2'] as $tahap => $label)
                    <a href="{{ request()->fullUrlWithQuery(['tahap' => $tahap]) }}" class="rounded-md px-4 py-2 text-xs uppercase tracking-wider transition-all {{ $activeTahap === $tahap ? 'border border-neutral-300 bg-white font-bold text-neutral-800 shadow-2xs dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100' : 'font-semibold text-neutral-500 hover:text-neutral-800 dark:text-neutral-400' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <div class="my-6 space-y-1 text-center">
                <h1 class="text-xs font-bold uppercase tracking-wider text-neutral-800 underline decoration-1 underline-offset-4 dark:text-neutral-100">REKAPITULASI TIPE TEMUAN</h1>
                <div class="text-xs font-bold uppercase tracking-wider text-neutral-700 underline decoration-1 underline-offset-4 dark:text-neutral-300" x-text="currentData.tahap_roman"></div>
                <div class="text-xs font-semibold text-neutral-600 underline decoration-1 underline-offset-4 dark:text-neutral-400" x-text="currentData.date_range"></div>
            </div>

            <h3 class="mb-3 text-xs font-bold text-neutral-800 dark:text-neutral-200">Rekap Status Per Tipe Temuan</h3>
            <div class="overflow-x-auto">
                <table class="w-full border-collapse border border-sky-300 text-xs dark:border-neutral-700">
                    <thead>
                        <tr class="bg-neutral-50/80 text-center font-bold tracking-wider text-neutral-600 dark:bg-neutral-900/60 dark:text-neutral-300">
                            <th class="border border-sky-300 px-4 py-3 text-left dark:border-neutral-700">TIPE TEMUAN</th>
                            <th class="border border-sky-300 px-4 py-3 dark:border-neutral-700">BELUM DITINJUT</th>
                            <th class="border border-sky-300 px-4 py-3 dark:border-neutral-700">SUDAH DITINJUT</th>
                            <th class="border border-sky-300 px-4 py-3 dark:border-neutral-700">KOREKSI</th>
                            <th class="border border-sky-300 px-4 py-3 dark:border-neutral-700">SELESAI</th>
                            <th class="border border-sky-300 px-4 py-3 dark:border-neutral-700">JUMLAH</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="row in currentData.rows" :key="row.tipe_temuan">
                            <tr class="hover:bg-neutral-50/50 dark:hover:bg-neutral-900/40">
                                <td class="border border-sky-300 px-4 py-3 font-bold uppercase dark:border-neutral-700" x-text="row.tipe_temuan"></td>
                                <template x-for="status in ['belum', 'sudah', 'koreksi', 'selesai']" :key="status">
                                    <td class="border border-sky-300 px-4 py-3 text-center font-medium dark:border-neutral-700">
                                        <template x-if="row[status] > 0"><a :href="buildTraceUrl('Semua', row.tipe_temuan, null, status === 'belum' ? 'Belum' : (status === 'sudah' ? 'Sudah' : status.charAt(0).toUpperCase() + status.slice(1)))" target="_blank" class="font-bold text-blue-600 hover:underline" x-text="row[status]"></a></template>
                                        <template x-if="row[status] <= 0"><span class="text-neutral-400">0</span></template>
                                    </td>
                                </template>
                                <td class="border border-sky-300 px-4 py-3 text-center font-bold dark:border-neutral-700">
                                    <template x-if="row.total > 0"><a :href="buildTraceUrl('Semua', row.tipe_temuan)" target="_blank" class="font-bold text-neutral-900 hover:text-blue-600 hover:underline dark:text-neutral-100" x-text="row.total"></a></template>
                                    <template x-if="row.total <= 0"><span class="text-neutral-400">0</span></template>
                                </td>
                            </tr>
                        </template>
                        <tr class="bg-[#fef3c7] font-bold text-neutral-900 dark:bg-amber-950/40 dark:text-amber-100">
                            <td class="border border-sky-300 px-4 py-3 uppercase dark:border-neutral-700">TOTAL</td>
                            <template x-for="status in ['belum', 'sudah', 'koreksi', 'selesai']" :key="'total-' + status">
                                <td class="border border-sky-300 px-4 py-3 text-center dark:border-neutral-700" x-text="currentData.total[status]"></td>
                            </template>
                            <td class="border border-sky-300 px-4 py-3 text-center dark:border-neutral-700" x-text="currentData.total.total"></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            {{-- 3D Donut Chart: Proporsi Temuan Per Tipe --}}
            <div class="my-8 rounded-xl border border-neutral-200 bg-neutral-50/50 p-6 shadow-2xs dark:border-neutral-800 dark:bg-neutral-900/40">
                <div class="mb-4 text-center">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-neutral-800 dark:text-neutral-200">
                        DIAGRAM TIPE TEMUAN
                    </h4>
                    <p class="mt-0.5 text-xs text-neutral-500 dark:text-neutral-400" x-text="'Proporsi Tipe Temuan - Tahap ' + activeTahap"></p>
                </div>

                <div class="grid grid-cols-1 items-center gap-6 lg:grid-cols-12">
                    <div class="flex flex-col items-center justify-center py-2 lg:col-span-7">
                        <canvas
                            x-ref="chartCanvas"
                            class="h-[260px] w-full max-w-[400px] cursor-pointer"
                            @mousemove="handleCanvasMouseMove($event)"
                            @mouseleave="setHovered(null)"
                        ></canvas>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:col-span-5 lg:grid-cols-1">
                        <template x-for="item in chartData.items" :key="'card-' + item.key">
                            <div
                                class="flex cursor-pointer items-center justify-between rounded-lg border p-3 transition-all duration-200"
                                :class="hoveredSlice === item.key
                                    ? 'border-sky-500 bg-sky-50/80 shadow-md ring-2 ring-sky-300 dark:border-sky-500 dark:bg-sky-950/50 dark:ring-sky-700 scale-[1.02] -translate-y-0.5'
                                    : 'border-neutral-200 bg-white shadow-2xs hover:border-neutral-300 dark:border-neutral-800 dark:bg-neutral-950 dark:hover:border-neutral-700'"
                                @mouseenter="setHovered(item.key)"
                                @mouseleave="setHovered(null)"
                            >
                                <div class="flex items-center gap-3">
                                    <span class="h-4 w-4 shrink-0 rounded-full shadow-xs" :style="`background-color: ${item.color};`"></span>
                                    <div>
                                        <span class="block text-xs font-bold text-neutral-800 dark:text-neutral-200" x-text="item.label"></span>
                                        <span class="block text-[11px] text-neutral-500 dark:text-neutral-400" x-text="item.pct + '% dari total temuan'"></span>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <span class="inline-flex items-center rounded-md px-2.5 py-1 text-xs font-bold text-white" :class="item.badgeClass" x-text="item.val + ' Temuan'"></span>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <h3 class="mb-3 mt-8 text-xs font-bold text-neutral-800 dark:text-neutral-200">Rekap Tipe Temuan Per Satker</h3>
            <div class="overflow-x-auto">
                <table class="w-full border-collapse border border-sky-300 text-xs dark:border-neutral-700">
                    <thead>
                        <tr class="bg-neutral-50/80 text-center font-bold tracking-wider text-neutral-600 dark:bg-neutral-900/60 dark:text-neutral-300">
                            <th class="border border-sky-300 px-3 py-3 dark:border-neutral-700">NO</th>
                            <th class="border border-sky-300 px-4 py-3 text-left dark:border-neutral-700">{{ strtoupper($lingkup) }}</th>
                            <th class="border border-sky-300 px-4 py-3 dark:border-neutral-700">BARU</th>
                            <th class="border border-sky-300 px-4 py-3 dark:border-neutral-700">BERULANG</th>
                            <th class="border border-sky-300 px-4 py-3 dark:border-neutral-700">MENONJOL</th>
                            <th class="border border-sky-300 px-4 py-3 dark:border-neutral-700">JUMLAH</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="row in currentData.satker_rows" :key="row.satker">
                            <tr class="hover:bg-neutral-50/50 dark:hover:bg-neutral-900/40">
                                <td class="border border-sky-300 px-3 py-3 text-center dark:border-neutral-700" x-text="row.no"></td>
                                <td class="border border-sky-300 px-4 py-3 dark:border-neutral-700"><button type="button" class="font-semibold uppercase text-sky-700 hover:underline dark:text-sky-400" x-on:click="selectedSatker = row" x-text="row.satker"></button></td>
                                <template x-for="type in ['baru', 'berulang', 'menonjol']" :key="type">
                                    <td class="border border-sky-300 px-4 py-3 text-center dark:border-neutral-700"><template x-if="row[type] > 0"><a :href="buildTraceUrl(row.satker, type.charAt(0).toUpperCase() + type.slice(1))" target="_blank" class="font-bold text-blue-600 hover:underline" x-text="row[type]"></a></template><template x-if="row[type] <= 0"><span class="text-neutral-400">0</span></template></td>
                                </template>
                                <td class="border border-sky-300 px-4 py-3 text-center font-bold dark:border-neutral-700" x-text="row.jumlah"></td>
                            </tr>
                        </template>
                        <tr class="bg-[#fef3c7] font-bold dark:bg-amber-950/40">
                            <td colspan="2" class="border border-sky-300 px-4 py-3 text-center uppercase dark:border-neutral-700">TOTAL</td>
                            <td class="border border-sky-300 px-4 py-3 text-center dark:border-neutral-700" x-text="currentData.satker_total.baru"></td>
                            <td class="border border-sky-300 px-4 py-3 text-center dark:border-neutral-700" x-text="currentData.satker_total.berulang"></td>
                            <td class="border border-sky-300 px-4 py-3 text-center dark:border-neutral-700" x-text="currentData.satker_total.menonjol"></td>
                            <td class="border border-sky-300 px-4 py-3 text-center dark:border-neutral-700" x-text="currentData.satker_total.jumlah"></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div x-show="selectedSatker" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" x-on:click.self="selectedSatker = null">
            <div class="max-h-[85vh] w-full max-w-4xl overflow-auto rounded-xl bg-white p-6 shadow-xl dark:bg-neutral-950">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-sm font-bold uppercase text-neutral-900 dark:text-neutral-100">Rincian Tipe Temuan — <span x-text="selectedSatker?.satker"></span></h3>
                    <button type="button" class="text-xl text-neutral-500" x-on:click="selectedSatker = null">&times;</button>
                </div>
                <table class="w-full border-collapse border border-sky-300 text-xs dark:border-neutral-700">
                    <thead><tr class="bg-neutral-50 text-center font-bold dark:bg-neutral-900"><th class="border border-sky-300 px-3 py-2">NO</th><th class="border border-sky-300 px-3 py-2 text-left">SUB UNIT</th><th class="border border-sky-300 px-3 py-2">BARU</th><th class="border border-sky-300 px-3 py-2">BERULANG</th><th class="border border-sky-300 px-3 py-2">MENONJOL</th><th class="border border-sky-300 px-3 py-2">JUMLAH</th></tr></thead>
                    <tbody>
                        <template x-for="sub in (selectedSatker?.sub_units || [])" :key="sub.nama_sub">
                            <tr><td class="border border-sky-300 px-3 py-2 text-center" x-text="sub.no"></td><td class="border border-sky-300 px-3 py-2" x-text="sub.nama_sub"></td><td class="border border-sky-300 px-3 py-2 text-center" x-text="sub.baru"></td><td class="border border-sky-300 px-3 py-2 text-center" x-text="sub.berulang"></td><td class="border border-sky-300 px-3 py-2 text-center" x-text="sub.menonjol"></td><td class="border border-sky-300 px-3 py-2 text-center font-bold" x-text="sub.jumlah"></td></tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-admin-layout>
