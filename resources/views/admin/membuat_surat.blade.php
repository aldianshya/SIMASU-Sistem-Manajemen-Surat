{{-- resources/views/buat-surat.blade.php --}}
@extends('layout.app')

@section('main')
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            color: #19467c;


        }

        .form-card {
            background: white;
            border-radius: 10px;
            padding: 40px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            color: #19467c;

        }

        label {
            font-weight: 500;
            color: #1F2937;
            /* abu gelap */
            font-size: 14px;
        }

        .form-control {
            background-color: #F9FAFB;
            border: 1px solid #E5E7EB;
            border-radius: 6px;
            font-size: 14px;
            padding: 10px;


        }

        .form-control:focus {
            border-color: #4C6EF5;
            box-shadow: 0 0 0 2px rgba(76, 110, 245, 0.2);
        }

        .btn-save {
            background-color: #4C6EF5;
            border: none;
            color: white;
            font-size: 16px;
            padding: 10px 40px;
            border-radius: 8px;
            transition: background-color 0.2s ease;
        }

        .btn-save:hover {
            background-color: #3B5BDB;
        }
    </style>

    <div style="background: #F8FAFF;  padding: 20px;">
        <h4 class="text-center mb-4 font-weight-bold" style="color: #19467c;">
            Buat Surat dari Template: {{ $template->nama_surat }}
        </h4>
        <div class="form-card">
            {{-- <h4 class="text-center mb-4 font-weight-bold" style="color: #19467c;">Buat Surat Tugas</h4> --}}
            <form method="POST" action="{{ route('membuat-surat.store') }}" style="color: #19467c;">
                @csrf
                <input type="hidden" name="template_id" value="{{ $template->id }}">

                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>Nomor Surat</label>
                        <input type="text" class="form-control" name="nomor_surat" placeholder="Lorem ipsum">
                    </div>
                    <div class="form-group col-md-6">
                        <label>Nama Penerima</label>
                        <input type="text" class="form-control" name="nama_penerima" placeholder="Lorem ipsum">
                    </div>
                    <div class="form-group col-md-6">
                        <label>NIP Penerima</label>
                        <input type="text" class="form-control" name="nip_penerima" placeholder="Lorem ipsum">
                    </div>
                    <div class="form-group col-md-6">
                        <label>Pangkat/Gol Penerima</label>
                        <input type="text" class="form-control" name="pangkat_penerima" placeholder="Lorem ipsum">
                    </div>
                    <div class="form-group col-md-6">
                        <label>Jabatan Penerima</label>
                        <input type="text" class="form-control" name="jabatan_penerima" value="CEO">
                    </div>
                    <div class="form-group col-md-6">
                        <label>Tanggal Surat Ditetapkan</label>
                        <input type="date" class="form-control" name="tanggal_surat">
                    </div>
                    <div class="form-group col-md-6">
                        <label>Jabatan Pemberi</label>
                        <input type="text" class="form-control" name="jabatan_pemberi" value="CEO">
                    </div>
                    <div class="form-group col-md-6">
                        <label>Nama Pemberi</label>
                        <input type="text" class="form-control" name="nama_pemberi" placeholder="Lorem ipsum">
                    </div>
                </div>

                <div class="text-center mt-3">
                    <button type="submit" class="btn-save">Save</button>
                </div>
            </form>

        </div>
    </div>
@endsection
