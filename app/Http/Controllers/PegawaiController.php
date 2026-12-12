<?php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use Illuminate\Http\Request;

class PegawaiController extends Controller
{
    public function index()
    {
        $pegawai = Pegawai::all();

        return view('pegawai.index', compact('pegawai'));
    }

    // Menampilkan halaman form
    public function create()
    {
        return view('pegawai.create');
    }

    public function destroy($id)
    {
        $pegawai = Pegawai::find($id);
        $pegawai->delete();

        return redirect('/pegawai')->with('success', 'Data pegawai berhasil dihapus!');
    }

    public function edit($id)
    {
        $p = Pegawai::findOrFail($id);

        return view('pegawai.edit', compact('p'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'nama' => 'required',
            'nip' => 'required',
            'jabatan' => 'required',
        ]);

        $p = Pegawai::findOrFail($id);
        $p->update($request->all());

        return redirect('/pegawai')->with('success', 'Data pegawai berhasil diubah!');
    }

    // Menyimpan data ke database
    public function store(Request $request)
    {
        $request->validate([
            'nama' => 'required',
            'nip' => 'required|unique:pegawais',
            'jabatan' => 'required',
        ]);

        Pegawai::create($request->all());

        return redirect('/pegawai')->with('success', 'Pegawai berhasil ditambahkan!');
    }
}
