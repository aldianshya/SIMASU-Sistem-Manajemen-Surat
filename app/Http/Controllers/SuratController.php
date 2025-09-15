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


        // Buat PDF baru berdasarkan template
        $pdf = new Fpdi();
        $pageCount = $pdf->setSourceFile($templateFullPath);

        for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
            $tplId = $pdf->importPage($pageNo);
            $size = $pdf->getTemplateSize($tplId);

            $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
            $pdf->useTemplate($tplId);

            // Set font
            $pdf->SetFont('Helvetica', '', 12);
            $pdf->SetTextColor(0, 0, 0); // hitam

            // Koordinat X,Y untuk teks nomor surat (atur sesuai posisi di template)
            $pdf->SetXY(50, 40);
            $pdf->Write(0, $request->nomor_surat);

            // Koordinat X,Y untuk tanggal
            $pdf->SetXY(150, 40);
            $pdf->Write(0, date('d-m-Y', strtotime($request->tanggal)));
        }

        $pdf->Output($outputPath, 'F');

        return response()->download($outputPath)->deleteFileAfterSend(true);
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
            'template_id' => 'required|exists:templates,id',
            'nomor_surat' => 'required|string',
            'nama_penerima' => 'required|string',
            'nama_pemberi' => 'required|string',
            'tanggal_surat' => 'required|date',
        ]);

        // Simpan data surat
        $letter = Letter::create([
            'user_id'       => Auth::id(),
            'template_id'   => $request->template_id,
            'nomor_surat'   => $request->nomor_surat,
            'nama_penerima' => $request->nama_penerima,
            'nama_pemberi'  => $request->nama_pemberi,
            'tanggal_surat' => $request->tanggal_surat,
        ]);

        // Ambil path template
        $template = Template::findOrFail($request->template_id);
        $filePath = storage_path('app/public/' . $template->file_path);
        $outputPath = storage_path('app/public/output.pdf');
        // dd($filePath);

        $pythonPath = "py";  // hasil dari `which python3`
        $scriptPath = base_path('scripts/find_text.py');
        $filePath   = storage_path('app/public/' . $template->file_path);
        $searchText = "no_surat";

        $command = $pythonPath . " "
            . escapeshellarg($scriptPath) . " "
            . escapeshellarg($filePath) . " "
            . escapeshellarg($searchText)
            . " 2>&1";

        // $coords = shell_exec($command);
        // // dd($command, $coords);


        // if (!$coords) {
        //     return response()->json(['error' => 'Placeholder no_surat tidak ditemukan'], 404);
        // }
        // // $output = shell_exec("python C:/Magang/SIMASU/scripts/find_text.py \"$pdfPath\" \"$searchText\"");
        // $coordsArray = json_decode($coords, true);

        // // dd($coords);
        // if ($coords) {
        //     $page = $coords['page'];
        //     $x    = $coords['x'];
        //     $y    = $coords['y'];
        // }
        $coords = shell_exec($command);

        $lines = explode("\n", trim($coords));
        $lastLine = end($lines);  // ambil baris terakhir (JSON)

        // decode JSON
        $coordsArray = json_decode($lastLine, true);

        if (!$coordsArray) {
            return response()->json([
                'error' => 'Placeholder no_surat tidak ditemukan atau JSON gagal dibaca',
                'raw'   => $coords
            ], 404);
        }

        $page = $coordsArray['page'];
        $x    = $coordsArray['x'];
        $y    = $coordsArray['y'];
        // $page = $page + 1;

        // dd([$page, $x, $y]);
        // Ambil koordinat dari request (misalnya "1,120,150")
        $coords = $request->coords; // string: "halaman,x,y"

        // Ubah string jadi array
        // list($page, $x, $y) = array_map('trim', explode(',', $coords));
        // dd($coordsArray);
        // Buka file PDF
        $pdf = new Fpdi();
        $pageCount = $pdf->setSourceFile($filePath);

        // loop semua halaman
        for ($i = 1; $i <= $pageCount; $i++) {
            $tplId = $pdf->importPage($i);
            $size  = $pdf->getTemplateSize($tplId);
            // dd($size);

            $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
            $pdf->useTemplate($tplId, 0, 0, $size['width'], $size['height']);

            if ($i == (int)$coordsArray['page']) {
                $x = (float) $coordsArray['x'];
                $yPdfMiner = (float) $coordsArray['y'];

                // konversi koordinat
                $y = $size['height'] - $yPdfMiner;

                $pdf->SetFont('Times', '', 11);
                $pdf->SetTextColor(0, 0, 0);
                $pdf->SetFillColor(255, 255, 255);

                // timpa placeholder (dibuat lebih besar supaya nutup semua teks lama)
                $pdf->Rect($x - 7, $y - 65, 20, 9, 'F');

                // tulis nomor surat baru (sedikit offset ke bawah biar pas di garis teks)
                $pdf->SetXY($x - 8, $y - 65);
                $pdf->Write(10, $request->nomor_surat);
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
}
