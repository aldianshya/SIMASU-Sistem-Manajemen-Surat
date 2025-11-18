<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Template;
use App\Models\Letter;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Exception;
use setasign\Fpdi\Fpdi;
use Smalot\PdfParser\Parser;
// use setasign\Fpdi\Fpdi;
use mikehaertl\pdftk\Pdf;
use Illuminate\Support\Str;
use setasign\Fpdi\PdfReader\PdfReader;
// use setasign\Fpdi\Fpdi;


class SuratController extends Controller
{

    public function keren()
    {
        return view('surat');
    }

        public function index()
        {
            // Hitung total
            $totalSuratKeluar = \App\Models\Letter::count();
            $jumlahTemplate = \App\Models\Template::count();

            // Data surat keluar per bulan (2025)
            $suratKeluar = [];
            for ($month = 1; $month <= 12; $month++) {
                $count = \App\Models\Letter::whereYear('created_at', 2025)
                    ->whereMonth('created_at', $month)
                    ->count();
                $suratKeluar[] = $count;
            }

            return view('admin.index', compact('totalSuratKeluar', 'jumlahTemplate', 'suratKeluar'));
        }


    public function dak(Request $request)
    {
        $request->validate([
            'template' => 'required|mimes:pdf',
            'nomor_surat' => 'required',
            'tanggal' => 'required|date',
        ]);

        // Simpan template
        // $templatePath = $request->file('template')->store('template.pdf');
        // $templateFullPath = $outputPath;

        // // Pastikan file ada
        // if (!file_exists($templateFullPath)) {
        //     dd("File tidak ditemukan: " . $templateFullPath);
        // }

        // Path output
        $outputPath = storage_path('app/template.pdf');
        $templateFullPath = $outputPath;

// ... tetap di method tambah setelah $coordsArray didapat

// Set font size (points)
$fontSize = 12;

// Buat FPDI dalam unit = points (pt)
$pdf = new Fpdi('P', 'pt');
$pageCount = $pdf->setSourceFile($filePath);

for ($i = 1; $i <= $pageCount; $i++) {
    $tplId = $pdf->importPage($i);
    $size  = $pdf->getTemplateSize($tplId);
    $width = $size['width'];
    $height = $size['height'];

    // Tambah page dengan size yang sama (satuan pt)
    $pdf->AddPage('P', [$width, $height]);
    $pdf->useTemplate($tplId, 0, 0, $width, $height);

    // jika ini halaman yang berisi placeholder
    if ($i === (int) $coordsArray['page']) {
        $x = (float) $coordsArray['x']; // in points
        $y = (float) $coordsArray['y']; // in points (top-left based)

        // Tweak/fine-tune offset (ubah kalau masih miss)
        $offsetX = 0;                     // geser horizontal (points)
        $offsetY = ($fontSize * 0.25);    // geser vertical (down). Naik = negatif, turun = positif

        // Siapkan font & warna
        $pdf->SetFont('Helvetica', '', $fontSize);
        $pdf->SetTextColor(0, 0, 0);

        // Optional: tutupi placeholder lama dengan kotak putih
        // Hitung lebar placeholder (misal kita tutupi '{{no_surat}}' atau panjang teks lama)
        $placeholderName = '{{' . $searchText . '}}';
        $placeholderWidth = $pdf->GetStringWidth($placeholderName);
        $rectHeight = $fontSize * 1.2; // sedikit lebih tinggi dari font
        // Karena Text() menggunakan y sebagai baseline, rectangle top = y - ascent ~ y - fontSize
        $rectTop = $y - ($fontSize * 0.85);
        $pdf->SetFillColor(255, 255, 255);
        $pdf->Rect($x - 1, $rectTop, $placeholderWidth + 2, $rectHeight, 'F');

        // Tulis teks baru (Text uses x,y with y = baseline)shel
        $pdf->Text($x + $offsetX, $y + $offsetY, $request->nomor_surat);
    }
}

$pdf->Output($outputPath, 'F');
return response()->download($outputPath);
    }

    // public function index($id)
    // {
    //     $template = Template::findOrFail($id);
    //     return view('admin.membuat_surat', compact('template'));
    //     // return view('admin.membuat_surat');
    // }
    public function createFromTemplate($id)
    {
        $template = Template::findOrFail($id);
        return view('admin.membuat_surat', compact('template'));
    }

    public function pilih()
    {
        $templates = Template::all();
        return view('admin.pilih-template', compact('templates'));
    }
    public function editTemplate($id)
    {
        $template = Template::findOrFail($id);
        return response()->json([
            'id' => $template->id,
            'nama_surat' => $template->nama_surat,
            'content' => $template->content_html // kolom HTML di DB
        ]);
    }
    public function update(Request $request)
    {
        $template = Template::findOrFail($request->id);
        $template->content_html = $request->content;
        $template->save();

        return redirect()->back()->with('success', 'Template berhasil diperbarui!');
    }

    public function riwayat()
    {
        return view('admin.riwayat-surat');
    }
    public function template()
    {
        // $templates = Template::latest()->get();
        $templates = Template::all();

        return view('admin.template-surat', compact('templates'));
    }
    public function store(Request $request)
    {
        // Validasi input
        $request->validate([
            'nama_surat' => 'required|string|max:255',
            'template' => 'required|file|mimes:pdf,doc,docx|max:2048',
        ]);
        // Simpan file ke storage/public/templates
        $filePath = $request->file('template')->store('templates', 'public');

        // Simpan ke database
        Template::create([
            'nama_surat' => $request->nama_surat,
            'file_path' => $filePath,
            'created_by' => Auth::id(),
        ]);

        return redirect()->back()->with('success', 'Template berhasil disimpan!');
    }
    public function getContent($id)
    {
        $template = Template::findOrFail($id);
        return response()->json([
            'content_html' => $template->content_html
        ]);
    }


    public function tambah(Request $request)
{
    $request->validate([
        'template_id'       => 'required|exists:templates,id',
        'nomor_surat'       => 'nullable|string',
        'nama_penerima'     => 'nullable|string',
        'nip_penerima'      => 'nullable|string',
        'pangkat_penerima'  => 'nullable|string',
        'jabatan_penerima'  => 'nullable|string',
        'unit_penerima'     => 'nullable|string',
        'tanggal_surat'     => 'nullable|date',
    ]);

    // Simpan data surat
    $letter = Letter::create([
        'user_id'       => Auth::id(),
        'template_id'   => $request->template_id,
        'nomor_surat'   => $request->nomor_surat,
        'nama_penerima' => $request->nama_penerima,
        'nip_penerima'           => $request->nip_penerima,
        'jabatan_penerima'       => $request->jabatan_penerima,
        'unitKerja_penerima'    => $request->unit_penerima,
        'pangkat_penerima'       => $request->pangkat_penerima,
        'tanggal_surat' => $request->tanggal_surat,
    ]);

    // Ambil path template
    $template   = Template::findOrFail($request->template_id);
    $filePath   = storage_path('app/public/' . $template->file_path);
    $outputPath = storage_path('app/public/output.pdf');

    $pythonPath = "py"; // sesuaikan dengan python3 di server
    $scriptPath = base_path('scripts/find_text.py');

    // Daftar placeholder yang dicari
    $placeholders = [
        'no_surat',
        'nama_penerima',
        'nip_penerima',
        'pangkat_penerima',
        'jabatan_penerima',
        'unitKerja_penerima',
        'tanggal_surat'
    ];

    $args = implode(' ', array_map('escapeshellarg', $placeholders));
    $command = "$pythonPath " . escapeshellarg($scriptPath) . " " . escapeshellarg($filePath) . " $args 2>&1";

    $coordsJson = shell_exec($command);
    $coordsArray = json_decode(trim($coordsJson), true);

    if (!$coordsArray) {
        return response()->json([
            'error' => 'Placeholder tidak ditemukan',
            'raw'   => $coordsJson
        ], 404);
    }

    // Data pengganti
    $mapData = [
        'no_surat'     => $request->nomor_surat,
        'nama_penerima'=> $request->nama_penerima,
        'nip_penerima'          => $request->nip_penerima,
        'pangkat_penerima'      => $request->pangkat_penerima,
        'jabatan_penerima'      => $request->jabatan_penerima,
        'unitKerja_penerima'   => $request->unit_penerima,
        'tanggal_surat'=> date('d-m-Y', strtotime($request->tanggal_surat)),
    ];

    // Render dengan FPDI
    $pdf = new Fpdi('P', 'pt');
    $pageCount = $pdf->setSourceFile($filePath);

    $fontSize = 12;
    $offsetX  = -3;
    $offsetY  = 3;
    $offsetRect = -23;

    for ($i = 1; $i <= $pageCount; $i++) {
        $tplId = $pdf->importPage($i);
        $size  = $pdf->getTemplateSize($tplId);

        $pdf->AddPage('P', [$size['width'], $size['height']]);
        $pdf->useTemplate($tplId, 0, 0, $size['width'], $size['height']);

        // Offset per field (bisa diatur sesuai kebutuhan)
$fieldOffsets = [
    'no_surat'     => ['x' => 5,  'y' => -3,  'rect' => 0],
    'nama_penerima'=> ['x' =>  0,  'y' => -2,  'rect' => 0],
    'nip_penerima'          => ['x' =>  0,  'y' => -2,  'rect' => 0],
    'pangkat_penerima'      => ['x' => 0,  'y' => -2,  'rect' => 0],
    'jabatan_penerima'      => ['x' => 0,  'y' => -2,  'rect' => -0.5],
    'unitKerja_penerima'   => ['x' => 0,  'y' => -2,  'rect' => 0],
    'tanggal_surat'=> ['x' => -3,  'y' => 3,  'rect' => -25],
];

foreach ($coordsArray as $coord) {
    if ($coord['page'] == $i) {
        $field = $coord['field'];
        $value = $mapData[$field] ?? null;

        $x = (float)$coord['x'];
        $y = (float)$coord['y'];

        $pdf->SetFont('Arial', '', $fontSize);
        $pdf->SetTextColor(0, 0, 0);

        // ambil offset sesuai field
        $ox = $fieldOffsets[$field]['x'] ?? 0;
        $oy = $fieldOffsets[$field]['y'] ?? 0;
        $or = $fieldOffsets[$field]['rect'] ?? 0;

        // Tutupi placeholder lama
        $rectHeight = $fontSize * 1.5;
        $rectTop = $y - ($fontSize * 1);

        $pdf->SetFillColor(255, 255, 255);

        // Hitung lebar max antara placeholder & replacement (kalau kosong pakai placeholder)
        $placeholderWidth = $pdf->GetStringWidth($field);
        $replacementWidth = $value ? $pdf->GetStringWidth($value) : 0;
        $rectWidth = max($placeholderWidth, $replacementWidth) ; // kasih padding biar aman

        $pdf->Rect($x + $or, $rectTop, $rectWidth, $rectHeight, 'F');

        // Tulis teks baru hanya kalau ada isinya
        if (!empty($value)) {
            $pdf->Text($x + $ox, $y + $oy, $value);
        }
    }
}

    }


    $pdf->Output($outputPath, 'F');
    return response()->download($outputPath);
}

    public function processReplacementWithFPDI($pdfPath, $placeholders, $pages)
    {
        $pdf = new Fpdi();
        $pageCount = $pdf->setSourceFile($pdfPath);

        for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
            $templateId = $pdf->importPage($pageNo);
            $pdf->AddPage();
            $pdf->useTemplate($templateId);

            // Analisis text positions pada halaman ini
            $pageObj = $pages[$pageNo - 1] ?? null;
            if ($pageObj) {
                // dd($pageObj);
                $textPositions = $this->extractTextPositions($pageObj);
                // dd($textPositions);

                // Replace placeholders
                foreach ($placeholders as $placeholder => $replacement) {
                    $this->replaceTextAtPositions($pdf, $textPositions, $placeholder, $replacement);
                }
            }
        }

        // Generate output path
        $outputPath = $this->generateOutputPath();
        $pdf->Output('F', $outputPath);

        return $outputPath;
    }
    public function extractTextPositions($pageObj)
    {
        $positions = [];

        try {
            // Dapatkan text dari page
            $pageText = $pageObj->getText();
            // Dapatkan data objects dari page untuk mencari posisi
            $pageDetails = $pageObj->getDetails();

            $positions = [];

            if (isset($pageDetails['Contents'])) {
                $content = $pageDetails['Contents'];

                if (is_array($content)) {
                    foreach ($content as $contentObj) {
                        if (is_object($contentObj) && method_exists($contentObj, 'getContent')) {
                            // kalau benar2 object stream
                            $contentData = $contentObj->getContent();
                            $this->parseContentForTextPositions($contentData, $positions);
                        } elseif (is_array($contentObj)) {
                            // ini kasus kamu: cuma dictionary ("Filter", "Length")
                            // TODO: resolve ke stream kalau library support
                            // sementara skip aja biar gak error
                            continue;
                        }
                    }
                } elseif (is_object($content) && method_exists($content, 'getContent')) {
                    $contentData = $content->getContent();
                    $this->parseContentForTextPositions($contentData, $positions);
                }

                // Debug hasil
                dd($positions);
            }

            // Jika tidak ditemukan posisi spesifik, fallback teks saja
            if (empty($positions)) {
                $positions[] = [
                    'text' => $pageText,
                    'x' => 100,
                    'y' => 100,
                    'font_size' => 12
                ];
            }
        } catch (Exception $e) {
            dd($e->getMessage());
        }

        return $positions;
    }
    public function parseContentForTextPositions($contentData, &$positions)
    {
        try {
            // Pattern sederhana Td + Tj
            preg_match_all(
                '/(\d+(?:\.\d+)?)\s+(\d+(?:\.\d+)?)\s+Td\s*\(((?:\\\\.|[^()]*)*)\)\s*Tj/i',
                $contentData,
                $matches,
                PREG_SET_ORDER
            );

            foreach ($matches as $match) {
                $positions[] = [
                    'text' => stripcslashes($match[3]),
                    'x' => floatval($match[1]),
                    'y' => floatval($match[2]),
                    'font_size' => 12
                ];
            }

            // Pattern Tm (matrix positioning) + Tj
            preg_match_all(
                '/BT\s+([0-9.\-]+)\s+([0-9.\-]+)\s+([0-9.\-]+)\s+([0-9.\-]+)\s+([0-9.\-]+)\s+([0-9.\-]+)\s+Tm\s*\(((?:\\\\.|[^()]*)*)\)\s*Tj\s+ET/s',
                $contentData,
                $matches,
                PREG_SET_ORDER
            );

            foreach ($matches as $match) {
                $positions[] = [
                    'text' => stripcslashes($match[7]),
                    'x' => floatval($match[5]),
                    'y' => floatval($match[6]),
                    'font_size' => 12
                ];
            }
        } catch (Exception $e) {
            // Abaikan error
        }
    }

    public function replaceTextAtPositions($pdf, $textPositions, $placeholder, $replacement)
    {
        foreach ($textPositions as $position) {
            if (strpos($position['text'], $placeholder) !== false) {
                // Set font yang sesuai
                $pdf->SetFont('Arial', '', $position['font_size']);

                // Hitung posisi untuk replacement
                $x = $position['x'];
                $y = $position['y'];

                // Buat background putih untuk menutupi text lama
                $pdf->SetFillColor(255, 255, 255);
                $placeholderWidth = $pdf->GetStringWidth($placeholder);
                $pdf->Rect($x, $y - $position['font_size'], $placeholderWidth + 5, $position['font_size'] + 2, 'F');

                // Tulis text baru
                $pdf->SetTextColor(0, 0, 0);
                $pdf->SetXY($x, $y);
                $pdf->Write($position['font_size'], $replacement);
            }
        }
    }
    public function generateOutputPath()
    {
        $tempDir = storage_path('app/temp/');
        if (!file_exists($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        return $tempDir . 'processed_' . time() . '_' . rand(1000, 9999) . '.pdf';
    }

    public function destroy($id)
{
    $template = Template::findOrFail($id);

    // hapus file fisik kalau ada
    if ($template->file_path && \Storage::exists('public/' . $template->file_path)) {
        \Storage::delete('public/' . $template->file_path);
    }

    // hapus dari database
    $template->delete();

    return redirect()->back()->with('success', 'Template berhasil dihapus');
}

}


