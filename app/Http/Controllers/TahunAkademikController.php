<?php

namespace App\Http\Controllers;

use App\Models\TahunAkademik;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TahunAkademikController extends Controller
{
    protected $model;
    public function __construct(TahunAkademik $tahun)
    {
        $this->model = $tahun;
    }
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $tahun = $this->model->all();
        return view('pages.tahunAkademik.index', compact('tahun'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'tahun' => 'required|numeric|unique:tahun_akademiks,tahun',
        ], [
            'tahun.required' => 'Tahun harus diisi',
            'tahun.numeric' => 'Tahun harus berupa angka',
            'tahun.unique' => 'Tahun akademik sudah ada',
        ]);
        try {
            $semester = ['Ganjil', 'Genap'];
            foreach ($semester as $key => $value) {
                $this->model->create([
                    'tahun' => $validated['tahun'],
                    'semester' => $value,
                ]);
            }
            return redirect()->back()->with('success', 'Tahun Akademik berhasil ditambahkan');
        } catch (\Throwable $th) {
            return redirect()->back()->with('error', 'Tahun Akademik gagal ditambahkan');
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, TahunAkademik $tahun)
    {
        $validated = $request->validate([
            'tahun' => [
                'required',
                'numeric',
                Rule::unique('tahun_akademiks', 'tahun')->where(fn ($query) => $query->where('tahun', '!=', $tahun->tahun)),
            ],
        ], [
            'tahun.required' => 'Tahun harus diisi',
            'tahun.numeric' => 'Tahun harus berupa angka',
            'tahun.unique' => 'Tahun akademik sudah ada',
        ]);
        try {
            // Semester Ganjil dan Genap selalu berbagi tahun yang sama.
            $this->model->where('tahun', $tahun->tahun)->update(['tahun' => $validated['tahun']]);
            return redirect()->back()->with('success', 'Tahun Akademik berhasil diubah');
        } catch (\Throwable $th) {
            return redirect()->back()->with('error', 'Tahun Akademik gagal diubah');
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(TahunAkademik $tahun)
    {
        try {
            $this->model->where('tahun', $tahun->tahun)->delete();
            return redirect()->back()->with('success', 'Tahun Akademik berhasil dihapus');
        } catch (\Throwable $th) {
            return redirect()->back()->with('error', 'Tahun Akademik gagal dihapus');
        }
    }

    /**
     * Aktifkan tahun akademik
     */
    public function aktif(TahunAkademik $tahun)
    {
        try {
            $status = 0;
            $cekTahun = $this->model->where('status', true)->where('tahun', $tahun->tahun)->first();
            if ($cekTahun) {
                $status = 1;
                $cekTahun->update([
                    'status' => false,
                ]);
            } else {
                $cek = $this->model->where('status', true)->first();
                if ($cek) {
                    return redirect()->back()->with('error', 'Tahun Akademik gagal diaktifkan, tahun akademik lain sudah aktif');
                }
                $status = 1;
            }
            $tahun->update([
                'status' => $status,
            ]);
            return redirect()->back()->with('success', 'Tahun Akademik berhasil diaktifkan');
        } catch (\Throwable $th) {
            dd($th->getMessage());
            return redirect()->back()->with('error', 'Tahun Akademik gagal diaktifkan');
        }
    }
}
