<?php

namespace App\Http\Controllers;

use App\Models\Catatan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CatatanController extends Controller
{
    /** Query dasar: hanya catatan milik user yang login. */
    private function milikSaya()
    {
        return Catatan::where('user_id', auth()->id());
    }

    /** Cari + urut yang dipakai bersama oleh index() dan arsip(). */
    private function terapkanFilter($query, Request $request)
    {
        if ($request->filled('cari')) {
            $keyword = '%' . $request->cari . '%';
            $query->where(function ($q) use ($keyword) {
                $q->where('judul', 'like', $keyword)
                  ->orWhere('isi', 'like', $keyword);
            });
        }

        $urut = $request->get('urut', 'terbaru');
        $query->orderBy('created_at', $urut === 'terlama' ? 'asc' : 'desc');

        return $query;
    }

    // ---------- Daftar aktif (Hari 18, 20-22, 26) ----------
    public function index(Request $request)
    {
        $query = $this->milikSaya()->where('is_archived', false);
        $query = $this->terapkanFilter($query, $request);

        $catatan = $query->paginate(5)->withQueryString();

        $jumlah_aktif = $this->milikSaya()->where('is_archived', false)->count();
        $jumlah_arsip = $this->milikSaya()->where('is_archived', true)->count();

        return view('catatan.index', compact('catatan', 'jumlah_aktif', 'jumlah_arsip'));
    }

    // ---------- Halaman arsip (Hari 19-22, 26) ----------
    public function arsip(Request $request)
    {
        $query = $this->milikSaya()->where('is_archived', true);
        $query = $this->terapkanFilter($query, $request);

        $catatan = $query->paginate(5)->withQueryString();
        $jumlah_arsip = $this->milikSaya()->where('is_archived', true)->count();

        return view('catatan.arsip', compact('catatan', 'jumlah_arsip'));
    }

    public function create()
    {
        return view('catatan.create');
    }

    // ---------- Simpan (Hari 7, 11, 14, 17) ----------
    public function store(Request $request)
    {
        $request->validate([
            'judul'    => 'required|max:255',
            'isi'      => 'required',
            'lampiran' => 'nullable|file|mimes:jpg,jpeg,png,pdf,txt|max:2048',
        ], [
            'judul.required' => 'Judul wajib diisi.',
            'judul.max'      => 'Judul maksimal 255 karakter.',
            'isi.required'   => 'Isi catatan wajib diisi.',
            'lampiran.mimes' => 'Lampiran harus berupa jpg, jpeg, png, pdf, atau txt.',
            'lampiran.max'   => 'Ukuran lampiran maksimal 2 MB.',
        ]);

        $data = $request->only(['judul', 'isi']);
        $data['user_id'] = auth()->id();

        if ($request->hasFile('lampiran')) {
            $file = $request->file('lampiran');
            $filename = time() . '_' . $file->getClientOriginalName();
            $file->storeAs('lampiran', $filename, 'public');
            $data['lampiran'] = $filename;
        }

        Catatan::create($data);

        return redirect('/catatan')->with('sukses', 'Catatan berhasil disimpan!');
    }

    public function show($id)
    {
        $catatan = $this->milikSaya()->where('id', $id)->firstOrFail();

        return view('catatan.show', compact('catatan'));
    }

    public function edit($id)
    {
        $catatan = $this->milikSaya()->where('id', $id)->firstOrFail();

        return view('catatan.edit', compact('catatan'));
    }

    public function update(Request $request, $id)
    {
        $catatan = $this->milikSaya()->where('id', $id)->firstOrFail();

        $request->validate([
            'judul'    => 'required|max:255',
            'isi'      => 'required',
            'lampiran' => 'nullable|file|mimes:jpg,jpeg,png,pdf,txt|max:2048',
        ], [
            'judul.required' => 'Judul wajib diisi.',
            'judul.max'      => 'Judul maksimal 255 karakter.',
            'isi.required'   => 'Isi catatan wajib diisi.',
            'lampiran.mimes' => 'Lampiran harus berupa jpg, jpeg, png, pdf, atau txt.',
            'lampiran.max'   => 'Ukuran lampiran maksimal 2 MB.',
        ]);

        $data = $request->only(['judul', 'isi']);

        if ($request->hasFile('lampiran')) {
            if ($catatan->lampiran) {
                Storage::disk('public')->delete('lampiran/' . $catatan->lampiran);
            }
            $file = $request->file('lampiran');
            $filename = time() . '_' . $file->getClientOriginalName();
            $file->storeAs('lampiran', $filename, 'public');
            $data['lampiran'] = $filename;
        }

        $catatan->update($data);

        return redirect("/catatan/{$catatan->id}")->with('sukses', 'Catatan berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $catatan = $this->milikSaya()->where('id', $id)->firstOrFail();

        if ($catatan->lampiran) {
            Storage::disk('public')->delete('lampiran/' . $catatan->lampiran);
        }

        $catatan->delete();

        return redirect('/catatan')->with('sukses', 'Catatan berhasil dihapus.');
    }

    // ---------- Arsip (Hari 18) ----------
    public function archive($id)
    {
        $catatan = $this->milikSaya()->where('id', $id)->firstOrFail();
        $catatan->is_archived = true;
        $catatan->save();

        return redirect('/catatan')->with('sukses', 'Catatan telah diarsipkan.');
    }

    public function unarchive($id)
    {
        $catatan = $this->milikSaya()->where('id', $id)->firstOrFail();
        $catatan->is_archived = false;
        $catatan->save();

        return redirect('/catatan')->with('sukses', 'Catatan dipulihkan dari arsip.');
    }

    // ---------- Ekspor CSV (Hari 27) ----------
    public function export()
    {
        $catatan = $this->milikSaya()
            ->where('is_archived', false)
            ->orderBy('created_at', 'desc')
            ->get();

        $filename = 'catatan_aktif_' . date('Y-m-d') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($catatan) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8 dengan benar
            fputcsv($handle, ['Judul', 'Isi', 'Tanggal Dibuat']);

            foreach ($catatan as $item) {
                fputcsv($handle, [
                    $item->judul,
                    $item->isi,
                    $item->created_at->format('Y-m-d H:i:s'),
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    // ---------- Impor CSV (Hari 28) ----------
    public function importForm()
    {
        return view('catatan.import');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:csv,txt|max:2048',
        ], [
            'file.required' => 'Pilih file CSV terlebih dahulu.',
            'file.mimes'    => 'File harus berformat CSV.',
            'file.max'      => 'Ukuran file maksimal 2 MB.',
        ]);

        $handle = fopen($request->file('file')->getPathname(), 'r');

        // Lewati baris header
        fgetcsv($handle);

        $jumlah = 0;

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) >= 2 && trim($row[0]) !== '') {
                Catatan::create([
                    'user_id'     => auth()->id(),
                    'judul'       => $row[0],
                    'isi'         => $row[1],
                    'is_archived' => false,
                ]);
                $jumlah++;
            }
        }

        fclose($handle);

        return redirect('/catatan')->with('sukses', "Berhasil mengimpor {$jumlah} catatan.");
    }
}
