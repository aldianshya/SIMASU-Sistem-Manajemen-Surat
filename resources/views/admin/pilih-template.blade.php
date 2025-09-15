{{-- resources/views/pilih-template.blade.php --}}
@extends('layout.app')

@section('main')
    <style>
        body {

            font-family: 'Poppins', sans-serif;
        }

        .template-card {
            background: white;
            border-radius: 8px;
            padding: 12px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.05);
            margin-bottom: 16px;
            cursor: pointer;
            transition: background 0.2s ease;
        }

        .template-card:hover {
            background-color: #F3F4F6;
        }

        .template-left {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .dot {
            width: 8px;
            height: 8px;
            background-color: #1E40AF;
            /* biru */
            border-radius: 50%;
        }

        .template-name {
            font-size: 14px;
            color: #1F2937;
            font-weight: 500;
        }

        .template-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #9CA3AF;
            font-size: 16px;
        }

        .template-actions i:hover {
            color: #4C6EF5;
        }

        .template-preview {
            background: white;
            border-radius: 8px;
            padding: 10px;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.05);
            margin-top: -10px;
            margin-bottom: 16px;
        }

        .btn-tambah {
            background-color: #1E40AF;
            color: white;
            border: none;
            padding: 8px 14px;
            border-radius: 6px;
            font-size: 14px;
            cursor: pointer;
            margin-top: 10px;
        }

        .btn-tambah:hover {
            background-color: #123073;
        }
    </style>

    <div style="background: #F8FAFF;  padding: 20px;">
        <h4 class="mb-4 font-weight-bold" style="color:#1F2937;">Buat Surat</h4>

        @foreach ($templates as $index => $template)
            <div class="template-card" data-target="preview{{ $index }}">
                <div class="template-left">
                    <div class="dot"></div>
                    <span class="template-name">{{ $template->nama_surat }}</span>
                </div>
                <div class="template-actions">
                    <i class="far fa-star"></i>
                </div>
            </div>
            <div id="preview{{ $index }}" class="template-preview" style="display: none;">
                @if (Str::endsWith($template->file_path, '.pdf'))
                    <iframe src="{{ asset('storage/' . $template->file_path) }}" width="100%" height="500px"
                        style="border:none; border-radius:6px;"></iframe>
                @else
                    <iframe
                        src="https://docs.google.com/viewer?url={{ urlencode(asset('storage/' . $template->file_path)) }}&embedded=true"
                        width="100%" height="500px" style="border:none; border-radius:6px;">
                    </iframe>
                @endif
                <div id="preview{{ $index }}" class="template-preview" style="display: none;">
    @if (Str::endsWith($template->file_path, '.pdf'))
        <iframe src="{{ asset('storage/' . $template->file_path) }}" width="100%" height="500px"
            style="border:none; border-radius:6px;"></iframe>
    @else
        <iframe
            src="https://docs.google.com/viewer?url={{ urlencode(asset('storage/' . $template->file_path)) }}&embedded=true"
            width="100%" height="500px" style="border:none; border-radius:6px;">
        </iframe>
    @endif

    <br>
    <a href="javascript:void(0)" onclick="editTemplate({{ $template->id }})" class="btn-tambah">
        Edit Surat
    </a>

    <div id="editor-container-{{ $template->id }}" style="display:none; margin-top:20px;">
        <form id="form-edit-{{ $template->id }}" method="POST" action="{{ route('template.update') }}">
            @csrf
            <input type="hidden" name="id" value="{{ $template->id }}">
            <textarea id="editor-{{ $template->id }}" name="content"></textarea>
            <br>
            <button type="submit" class="btn-tambah">Simpan Perubahan</button>
        </form>
    </div>
</div>


                <br>
                {{-- <a href="{{ route('membuat-surat') }}" class="btn-tambah">Tambah Surat</a> --}}
                <a href="{{ route('membuat-surat', ['id' => $template->id]) }}" class="btn-tambah">Tambah Surat</a>

            </div>
        @endforeach
    </div>
<script src="https://cdn.tiny.cloud/1/no-api-key/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
<script>
function editTemplate(id) {
    fetch(`/template/${id}/content`) // endpoint ambil isi HTML dari server
        .then(res => res.json())
        .then(data => {
            let container = document.getElementById(`editor-container-${id}`);
            container.style.display = 'block';

            tinymce.init({
                selector: `#editor-${id}`,
                height: 500,
                menubar: true,
                plugins: 'print preview paste importcss searchreplace autolink autosave save code fullscreen image link media table lists wordcount help',
                toolbar: 'undo redo | bold italic underline | alignleft aligncenter alignright | numlist bullist | forecolor backcolor removeformat | fullscreen preview save',
                setup: function (editor) {
                    editor.on('init', function () {
                        editor.setContent(data.content_html || '');
                    });
                }
            });
        });
}
</script>

    <script>
        document.querySelectorAll('.template-card').forEach(card => {
            card.addEventListener('click', function() {
                const target = document.getElementById(this.dataset.target);
                const isVisible = target.style.display === 'block';

                // Tutup semua preview
                document.querySelectorAll('.template-preview').forEach(p => p.style.display = 'none');

                // Buka kalau sebelumnya tertutup
                if (!isVisible) {
                    target.style.display = 'block';
                }
            });
        });

        // Event klik "Tambah Surat"
        // document.querySelectorAll('.btn-tambah').forEach(btn => {
        //     btn.addEventListener('click', function () {
        //         alert("Form tambah surat bisa dibuka di sini.");
        //     });
        // });
    </script>

    {{-- Font Awesome --}}
    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
@endsection
