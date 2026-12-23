<?php

return [
    'required' => ':Attribute wajib diisi.',
    'string' => ':Attribute harus berupa teks.',
    'integer' => ':Attribute harus berupa angka bulat.',
    'numeric' => ':Attribute harus berupa angka.',
    'decimal' => ':Attribute paling banyak :decimal angka di belakang koma.',
    'date_format' => ':Attribute harus berupa tanggal yang benar.',
    'in' => ':Attribute yang dipilih tidak tersedia.',
    'exists' => ':Attribute yang dipilih tidak tersedia.',
    'unique' => ':Attribute sudah dipakai.',
    'confirmed' => 'Ulangan :attribute tidak sama.',
    'current_password' => 'Password lama salah.',
    'regex' => 'Format :attribute tidak sesuai.',
    'file' => ':Attribute harus berupa berkas.',
    'mimes' => ':Attribute harus berupa gambar JPG, PNG, WEBP, atau GIF.',
    'uploaded' => ':Attribute gagal diunggah. Ukuran berkas mungkin terlalu besar.',
    'boolean' => ':Attribute tidak sesuai.',
    'max' => [
        'numeric' => ':Attribute paling besar :max.',
        'string' => ':Attribute paling panjang :max karakter.',
        'file' => ':Attribute paling besar 5 MB.',
    ],
    'min' => [
        'numeric' => ':Attribute paling kecil :min.',
        'string' => ':Attribute minimal :min karakter.',
    ],
    'attributes' => [
        'username' => 'username', 'password' => 'password', 'current_password' => 'password lama',
        'name' => 'nama', 'role' => 'role', 'reg_no' => 'nomor registrasi', 'po_no' => 'nomor PO / penawaran',
        'letter_date' => 'tanggal penawaran', 'client' => 'klien', 'pic_user_id' => 'penanggung jawab',
        'value' => 'nilai project', 'kasbon_limit' => 'batas kas bon', 'start_date' => 'tanggal mulai',
        'notes' => 'catatan', 'date' => 'tanggal', 'project_id' => 'project', 'kasbon_id' => 'kas bon',
        'amount' => 'jumlah', 'photo' => 'foto bukti', 'item' => 'nama barang', 'qty' => 'jumlah barang',
        'unit_price' => 'harga satuan', 'supplier' => 'supplier', 'category' => 'kategori',
        'description' => 'keterangan', 'service' => 'nama jasa', 'vendor' => 'vendor', 'status' => 'status bayar',
    ],
];
