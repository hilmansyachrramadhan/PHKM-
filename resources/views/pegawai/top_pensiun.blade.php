@extends('layouts.main')

@section('konten')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>

<div class="mb-10">
    <h2 class="text-3xl font-black text-slate-800 uppercase tracking-tighter">Top 5 Sebaran Pensiun</h2>
    <p class="text-slate-400 font-medium text-sm">Klik pada Satuan Kerja untuk melihat daftar pegawai secara cepat.</p>
</div>

{{-- NOTIFIKASI KE HALAMAN TABEL DETAIL --}}
<div onclick="window.location='{{ route('pensiun.index') }}'" 
     class="mb-10 bg-indigo-600 p-6 rounded-[35px] shadow-xl shadow-indigo-100 flex items-center justify-between cursor-pointer group hover:bg-indigo-700 transition-all text-white">
    <div class="flex items-center gap-5">
        <div class="bg-white/20 p-4 rounded-2xl backdrop-blur-md">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 002-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
            </svg>
        </div>
        <div>
            <h4 class="font-bold text-xl leading-none">Eksplorasi Data Lengkap</h4>
            <p class="opacity-80 text-sm mt-1">Gunakan halaman tabel untuk filter pencarian yang lebih kompleks.</p>
        </div>
    </div>
    <div class="bg-white/10 p-3 rounded-full group-hover:translate-x-2 transition-all">
        <span class="text-2xl font-black">→</span>
    </div>
</div>

{{-- GRID TOP 5 --}}
<div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-12">
    @php
        $sections = [
            ['title' => "Tahun Ini ($tahun_ini)", 'data' => $top_ini, 'color' => 'emerald', 'bg' => 'bg-emerald-50', 'year' => $tahun_ini],
            ['title' => "3 Tahun Lagi ($tahun_3)", 'data' => $top_3, 'color' => 'amber', 'bg' => 'bg-amber-50', 'year' => $tahun_3],
            ['title' => "5 Tahun Lagi ($tahun_5)", 'data' => $top_5, 'color' => 'rose', 'bg' => 'bg-rose-50', 'year' => $tahun_5]
        ];
    @endphp

    @foreach($sections as $s)
    <div class="bg-white p-8 rounded-[45px] border border-slate-100 shadow-sm transition-all hover:shadow-md">
        <h3 class="text-[10px] font-black text-slate-400 uppercase tracking-[0.3em] mb-8 text-center">{{ $s['title'] }}</h3>
        <div class="space-y-4">
            @forelse($s['data'] as $index => $item)
            <div onclick="showDetail('{{ $item->IdSatker }}', '{{ $item->NamaSatker }}', '{{ $s['year'] }}')" 
                 class="p-5 rounded-3xl {{ $s['bg'] }} border border-transparent hover:border-{{ $s['color'] }}-200 hover:bg-white transition-all group cursor-pointer">
                <div class="flex items-center gap-4">
                    <div class="text-2xl font-black text-slate-300 group-hover:text-{{ $s['color'] }}-500 transition-colors">{{ $index + 1 }}</div>
                    <div class="flex-1">
                        <p class="text-[11px] font-black text-slate-800 uppercase leading-tight">{{ $item->NamaSatker }}</p>
                        <p class="text-[9px] font-bold text-{{ $s['color'] }}-600 uppercase mt-1 italic tracking-tighter">Klik lihat detail</p>
                    </div>
                    <div class="text-right">
                        <p class="text-2xl font-black text-slate-800 leading-none">{{ $item->total }}</p>
                        <p class="text-[9px] font-bold text-slate-400 uppercase mt-1">Orang</p>
                    </div>
                </div>
            </div>
            @empty
            <div class="text-center py-20 text-slate-300 italic font-bold">Data Kosong</div>
            @endforelse
        </div>
    </div>
    @endforeach
</div>

{{-- CHART SEBARAN --}}
<div class="bg-white p-10 rounded-[45px] border border-slate-100 shadow-sm mb-12">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
        <div>
            <h3 class="text-2xl font-black text-slate-800 uppercase tracking-tighter italic">Sebaran Kelompok Jabatan</h3>
            <p class="text-slate-400 text-sm font-medium">Statistik nasional purna bakti tahun {{ $tahun_ini }}</p>
        </div>
        <button type="button" onclick="exportChartToPdf()" class="inline-flex items-center gap-2 px-5 py-3 bg-rose-600 hover:bg-rose-700 text-white rounded-2xl font-black text-xs uppercase tracking-wider transition-all shadow-lg shadow-rose-100">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
            Export to PDF
        </button>
    </div>
    <div class="h-[600px] w-full">
        <canvas id="chartJabatanPensiun"></canvas>
    </div>
</div>

{{-- MODAL POP-UP DETAIL PEGAWAI --}}
<div id="modalDetail" class="fixed inset-0 z-[2000] hidden overflow-y-auto">
    <div class="flex items-center justify-center min-h-screen px-4">
        <div class="fixed inset-0 bg-slate-900/90 backdrop-blur-sm transition-opacity" onclick="closeModal()"></div>
        
        <div class="relative bg-white w-full max-w-4xl rounded-[40px] shadow-2xl overflow-hidden transform transition-all">
            <div class="bg-emerald-600 p-8 text-white flex justify-between items-center">
                <div>
                    <h3 class="text-2xl font-black uppercase tracking-tighter" id="modalTitle">Nama Satker</h3>
                    <p class="text-emerald-100 text-[10px] font-bold uppercase tracking-[0.2em] mt-1" id="modalSubTitle"></p>
                </div>
                <button onclick="closeModal()" class="h-10 w-10 flex items-center justify-center rounded-full bg-white/10 hover:bg-white/20 transition-all text-xl">✕</button>
            </div>
            
            <div class="p-8">
                <div class="max-h-[500px] overflow-y-auto pr-2 custom-scroll">
                    <table class="w-full">
                        <thead class="sticky top-0 bg-white border-b-2 border-slate-50">
                            <tr class="text-[10px] font-black text-slate-400 uppercase tracking-widest text-left">
                                <th class="pb-4">No</th>
                                <th class="pb-4">Identitas Pegawai</th>
                                <th class="pb-4">Jabatan</th>
                                <th class="pb-4 text-center">TMT Pensiun</th>
                            </tr>
                        </thead>
                        <tbody id="modalBody" class="divide-y divide-slate-50">
                            </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function showDetail(id, nama, tahun) {
    $('#modalTitle').text(nama);
    $('#modalSubTitle').text('Prediksi Pensiun Tahun ' + tahun);
    $('#modalBody').html('<tr><td colspan="4" class="py-20 text-center font-black text-slate-300 animate-pulse uppercase tracking-widest">Memuat Data...</td></tr>');
    $('#modalDetail').removeClass('hidden');
    $('body').addClass('overflow-hidden'); // Disable scroll body

    $.ajax({
        url: "{{ route('pensiun.ajax') }}",
        type: "GET",
        data: { id: id, tahun: tahun },
        success: function(data) {
            let html = '';
            if(data.length > 0) {
                data.forEach((item, index) => {
                    html += `
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="py-4 text-[11px] font-bold text-slate-400">${index + 1}</td>
                            <td class="py-4">
                                <div class="font-black text-slate-800 text-[13px] uppercase tracking-tight">${item.NamaLengkap}</div>
                                <div class="text-[10px] text-slate-400 font-bold tracking-wider">${item.NIPBaru}</div>
                            </td>
                            <td class="py-4 text-[11px] font-bold text-slate-500 italic">${item.NamaJabatan}</td>
                            <td class="py-4 text-center">
                                <span class="bg-emerald-100 text-emerald-700 px-4 py-1.5 rounded-full text-[10px] font-black tracking-tighter">
                                    ${item.TglPensiun}
                                </span>
                            </td>
                        </tr>`;
                });
            } else {
                html = '<tr><td colspan="4" class="py-20 text-center text-slate-300 font-bold italic">Tidak ada data ditemukan</td></tr>';
            }
            $('#modalBody').html(html);
        }
    });
}

function closeModal() {
    $('#modalDetail').addClass('hidden');
    $('body').removeClass('overflow-hidden');
}

// Chart Render (Horizontal)
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('chartJabatanPensiun').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: @json($stats_labels),
            datasets: [{
                label: 'Jumlah',
                data: @json($stats_values),
                backgroundColor: '#6366f1',
                borderRadius: 12,
                barThickness: 25
            }]
        },
        options: {
            indexAxis: 'y',
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { display: false }, ticks: { font: { weight: 'bold' } } },
                y: { ticks: { font: { weight: '900', size: 10 }, color: '#1e293b' } }
            }
        }
    });
});

function exportChartToPdf() {
    const canvas = document.getElementById('chartJabatanPensiun');
    if (!canvas) return;

    // Background putih agar canvas transparan tetap terlihat bersih di PDF
    const tempCanvas = document.createElement('canvas');
    tempCanvas.width = canvas.width;
    tempCanvas.height = canvas.height;
    const ctx = tempCanvas.getContext('2d');
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, tempCanvas.width, tempCanvas.height);
    ctx.drawImage(canvas, 0, 0);

    const imgData = tempCanvas.toDataURL('image/png', 1.0);
    const { jsPDF } = window.jspdf;
    const pdf = new jsPDF({
        orientation: 'landscape',
        unit: 'mm',
        format: 'a4'
    });

    pdf.setFont('helvetica', 'bold');
    pdf.setFontSize(16);
    pdf.setTextColor(15, 23, 42);
    pdf.text('GRAFIK SEBARAN KELOMPOK JABATAN PEGAWAI PENSIUN', 14, 16);

    pdf.setFont('helvetica', 'normal');
    pdf.setFontSize(10);
    pdf.setTextColor(100, 116, 139);
    pdf.text('Statistik Nasional Purna Bakti Tahun {{ $tahun_ini }} | Mahkamah Agung Republik Indonesia', 14, 22);

    pdf.setDrawColor(226, 232, 240);
    pdf.setLineWidth(0.5);
    pdf.line(14, 25, 283, 25);

    const imgWidth = 269;
    const imgHeight = (canvas.height / canvas.width) * imgWidth;
    const finalHeight = Math.min(imgHeight, 160);
    pdf.addImage(imgData, 'PNG', 14, 30, imgWidth, finalHeight);

    pdf.setFontSize(8);
    pdf.setTextColor(148, 163, 184);
    pdf.text('Dicetak dari SIMPEG & SIKEP Analytics Dashboard pada ' + new Date().toLocaleString('id-ID'), 14, 202);

    pdf.save('Sebaran_Kelompok_Jabatan_Pensiun_{{ $tahun_ini }}.pdf');
}
</script>
<style>
.custom-scroll::-webkit-scrollbar { width: 5px; }
.custom-scroll::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
</style>
@endsection