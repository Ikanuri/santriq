<?php

namespace App\Http\Controllers;

use App\Models\RayonKamar;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RayonKamarController extends Controller
{
    protected $model;
    public function __construct(RayonKamar $rayonKamar)
    {
        $this->model = $rayonKamar;
    }
    public function index()
    {
        $rayonKamars = RayonKamar::all();
        return view('pages.rayon-kamar.index', compact('rayonKamars'));
    }
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|unique:rayon_kamars,nama',
        ], [
            'nama.required' => 'Nama rayon harus diisi',
            'nama.unique' => 'Nama rayon sudah ada',
        ]);
        try {
            $this->model->create($validated);
            return redirect()->back()->with('success', 'Data berhasil disimpan');
        } catch (\Throwable $th) {
            return redirect()->back()->with('error', $th->getMessage());
        }
    }
    public function update(Request $request, RayonKamar $rayon)
    {
        $validated = $request->validate([
            'nama' => ['required', Rule::unique('rayon_kamars', 'nama')->ignore($rayon->id)],
        ], [
            'nama.required' => 'Nama rayon harus diisi',
            'nama.unique' => 'Nama rayon sudah ada',
        ]);
        try {
            $rayon->update($validated);
            return redirect()->back()->with('success', 'Data berhasil diupdate');
        } catch (\Throwable $th) {
            return redirect()->back()->with('error', $th->getMessage());
        }
    }
    public function destroy(RayonKamar $rayon)
    {
        try {
            $rayon->delete();
            return redirect()->back()->with('success', 'Data berhasil dihapus');
        } catch (\Throwable $th) {
            return redirect()->back()->with('error', $th->getMessage());
        }
    }
}
