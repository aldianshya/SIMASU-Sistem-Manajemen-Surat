@extends('layout.app')

@section('main')
<div style="background: #F8FAFF;  padding: 20px;">

    <h3 class="mb-4" style="color:#0b3c91; font-weight: 600;">Dashboard</h3>

    <div class="row gx-4 gy-4 mb-5">
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card shadow-sm p-3" style="border-radius: 12px; background: #fff;">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <div style="font-size: 14px; font-weight: 600; color:#0b3c91;">Total Surat Keluar</div>
                        <div style="font-size: 28px; font-weight: 700; color:#0b3c91;">
                            {{ $totalSuratKeluar }}
                        </div>
                    </div>
                    <div style="background:#ffd4bf; border-radius: 50%; padding: 12px;">
                        <i class="bi bi-stack" style="font-size: 20px; color:#ff7a41;"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-lg-3">
            <div class="card shadow-sm p-3" style="border-radius: 12px; background: #fff;">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <div style="font-size: 14px; font-weight: 600; color:#0b3c91;">Jumlah Template</div>
                        <div style="font-size: 28px; font-weight: 700; color:#0b3c91;">
                            {{ $jumlahTemplate }}
                        </div>
                    </div>
                    <div style="background:#d2f8e6; border-radius: 50%; padding: 12px;">
                        <i class="bi bi-file-earmark-text" style="font-size: 20px; color:#35d49a;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <div class="card p-4 shadow-sm" style="border-radius: 12px; background: #fff;">
    <h5 class="mb-3" style="color:#0b3c91; font-weight: 600;">Statistik Surat Keluar Tahun 2025</h5>
    <div class="chart-container" style="position: relative; height: 300px; width: 100%;">
        <canvas id="suratChart"></canvas>
    </div>
    <div class="mt-3 d-flex flex-wrap justify-content-center gap-3" style="font-size: 14px; color:#0b3c91;">
        <div><span style="background: #4C6EF5; display:inline-block; width:14px; height:14px; border-radius:4px; margin-right:6px;"></span>Surat Keluar</div>
    </div>
</div>

{{-- Chart.js --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const ctx = document.getElementById('suratChart').getContext('2d');

    const gradientKeluar = ctx.createLinearGradient(0, 0, 0, 200);
    gradientKeluar.addColorStop(0, 'rgba(76, 110, 245, 0.7)');
    gradientKeluar.addColorStop(1, 'rgba(76, 110, 245, 0.2)');

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
            datasets: [
                {
                    label: 'Surat Keluar',
                    data: @json($suratKeluar),
                    backgroundColor: gradientKeluar,
                    borderColor: 'rgba(76, 110, 245, 1)',
                    fill: true,
                    tension: 0.4,
                    pointRadius: 4,
                    pointBackgroundColor: '#4C6EF5',
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: true } },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: '#0b3c91' }
                },
                y: {
                    beginAtZero: true,
                    ticks: { color: '#0b3c91' },
                    grid: { color: '#eaeaea' }
                }
            }
        }
    });
</script>

    {{-- Bootstrap Icons --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
@endsection
