<form action="{{ route('surat.store') }}" method="POST" enctype="multipart/form-data">
  @csrf
  <label>Template PDF (punya field):</label>
  <input type="file" name="template" accept="application/pdf" required>

  <label>Nomor Surat</label>
  <input type="text" name="nomor_surat" required>

  <label>Tanggal</label>
  <input type="date" name="tanggal" required>

  <button type="submit">Generate PDF</button>
</form>
