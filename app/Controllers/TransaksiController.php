<?php

namespace App\Controllers;

// Memuat file Transaksi_helper secara manual agar fungsi perhitungan UAS langsung dikenali
include_once APPPATH . 'Helpers/Transaksi_helper.php';

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;
use App\Services\RajaOngkirService;
use App\Models\TransactionModel;
use App\Models\TransactionDetailModel;

class TransaksiController extends BaseController
{
    protected $cart;
    protected $transactionModel;
    protected $transactionDetailModel;

    public function __construct()
    {
        // Meload helper bawaan CodeIgniter
        helper(['number', 'form']);
        $this->cart = service('cart');
        $this->transactionModel = new TransactionModel();
        $this->transactionDetailModel = new TransactionDetailModel();
    }

    public function index()
    {  
        $data = [
            'items' => $this->cart->contents(), 
            'total' => $this->cart->total() 
        ];

        return view('v_keranjang', $data);
    }

    public function cart_add()
    {
        $this->cart->insert([
            'id'      => $this->request->getPost('id'),
            'qty'     => 1,
            'price'   => $this->request->getPost('harga'),
            'name'    => $this->request->getPost('nama'),
            'options' => [
                'foto' => $this->request->getPost('foto')
            ]
        ]);
        
        session()->setFlashdata(
            'success',
            'Produk berhasil ditambahkan ke keranjang. 
            <a href="' . base_url('keranjang') . '">Lihat</a>'
        );
        
        return redirect()->to(base_url('/'));
    } 

    public function cart_edit()
    {
        // PENGAMAN OTOMATIS: Cek apakah input qty dikirim dalam bentuk array biasa
        $qtyPost = $this->request->getPost('qty');

        if (is_array($qtyPost)) {
            // Jika dikirim berupa array, update berdasarkan rowid produk
            foreach ($qtyPost as $rowid => $qty) {
                $this->cart->update([
                    'rowid' => $rowid,
                    'qty'   => $qty
                ]);
            }
        } else {
            // STRUKTUR ASLI KAMU (DIPERTAHANKAN): Jika menggunakan penamaan dinamis qty1, qty2, dst.
            $i = 1;
            foreach ($this->cart->contents() as $item) {
                $qty = $this->request->getPost('qty' . $i++);

                // Update hanya jika nilai qty dari form tidak kosong
                if ($qty !== null) {
                    $this->cart->update([
                        'rowid' => $item['rowid'],
                        'qty'   => $qty
                    ]);
                }
            }
        }

        session()->setFlashdata(
            'success',
            'Keranjang berhasil diperbarui'
        );

        return redirect()->to(base_url('keranjang'));
    }

    public function cart_delete($rowid)
    {
        $this->cart->remove($rowid);

        session()->setFlashdata(
            'success',
            'Produk berhasil dihapus dari keranjang'
        );

        return redirect()->to(base_url('keranjang'));
    }

    public function cart_clear()
    {
        $this->cart->destroy();

        session()->setFlashdata(
            'success',
            'Keranjang berhasil dikosongkan'
        );

        return redirect()->to(base_url('keranjang'));
    }

    // ==========================================
    // UPDATE HALAMAN VIEW CHECKOUT
    // ==========================================
    public function checkout()
    {
        $service = new RajaOngkirService();
        $response = $service->getDestination('semarang');
        $response2 = $service->getCost('64999', '65042', '1000', 'jne');

        $totalHarga = $this->cart->total();
        
        // Ambil input kupon dari query string jika ada pencarian/input dinamis (opsional)
        $kupon_code = $this->request->getGet('kupon_code') ?? '';

        // Panggil fungsi helper baru khusus UAS untuk ditampilkan di view v_checkout
        $biayaAdmin   = hitung_biaya_admin($totalHarga);
        $diskonKupon  = hitung_diskon_kupon($totalHarga, $kupon_code);
        $cashback     = hitung_cashback($totalHarga);

        $data = [
            'items'         => $this->cart->contents(),
            'total'         => $totalHarga,
            'biayaAdmin'    => $biayaAdmin,
            'kuponCode'     => $kupon_code,
            'diskonKupon'   => $diskonKupon,
            'cashback'      => $cashback,
            'response'      => $response,
            'response2'     => $response2
        ];

        return view('v_checkout', $data);
    }

    public function destinations()
    {
        $search = $this->request->getGet('q');

        $service = new RajaOngkirService();
        $response = $service->getDestination($search);

        $results = [];
        $data = $response['data'] ?? [];

        foreach ($data as $item) {
            $results[] = [
                'id'   => $item['id'],
                'text' => $item['label']
            ];
        }

        return $this->response->setJSON([
            'results' => $results
        ]);
    }

    public function costs()
    {
        $destination = $this->request->getGet('destination');

        $service = new RajaOngkirService();
        $response = $service->getCost('64999', $destination, '1000', 'jne');

        $results = [];
        $data = $response['data'] ?? [];

        foreach ($data as $item) {
            $results[] = [
                'service'     => $item['service'],
                'description' => $item['description'],
                'cost'        => $item['cost'],
                'etd'         => $item['etd']
            ];
        }

        return $this->response->setJSON([
            'results' => $results
        ]);
    }

    // ==========================================
    // UPDATE PROSES SIMPAN DATA KE DATABASE (SUBMIT)
    // ==========================================
    public function buy()
    { 
        $cartItems = $this->cart->contents();

        if (empty($cartItems)) {
            return redirect()->back();
        }

        $db = \Config\Database::connect();
        $db->transStart(); 

        $subtotal = 0;
        foreach ($cartItems as $item) {
            $subtotal += $item['qty'] * $item['price'];
        }

        $kupon_code = (string) $this->request->getPost('kupon_code');

        $biaya_admin  = hitung_biaya_admin($subtotal);
        $diskon_kupon = hitung_diskon_kupon($subtotal, $kupon_code);
        $cashback     = hitung_cashback($subtotal);

        $ongkir = (int) $this->request->getPost('ongkir');

        $grand_total = ($subtotal - $diskon_kupon + $biaya_admin) + $ongkir;

        $transaction = [
            'username'     => $this->request->getPost('username'),
            'alamat'       => $this->request->getPost('alamat'),
            'ongkir'       => $ongkir,
            'total_harga'  => $subtotal, 
            
            // Simpan 4 field baru hasil perhitungan UAS ke database
            'biaya_admin'  => $biaya_admin,
            'kupon_code'   => !empty($kupon_code) ? strtoupper(trim($kupon_code)) : null,
            'diskon_kupon' => $diskon_kupon,
            'cashback'     => $cashback,
            
            'grand_total'  => $grand_total, // Pastikan kolom grand_total diisi nilai kalkulasi akhir
            'status'       => 0, 
        ];

        // insert transaction
        if (!$this->transactionModel->insert($transaction)) {
            $db->transRollback();
            return redirect()->back()->with('error', 'Gagal membuat transaksi');
        }

        $transactionId = $this->transactionModel->getInsertID();

        // insert transaction detail
        foreach ($cartItems as $item) {
            $this->transactionDetailModel->insert([
                'transaction_id' => $transactionId,
                'product_id'     => $item['id'],
                'jumlah'         => $item['qty'],
                'diskon'         => 0,
                'subtotal_harga' => $item['qty'] * $item['price'] 
            ]);
        }

        $db->transComplete();

        if (!$db->transStatus()) {
            return redirect()->back()->with('error', 'Gagal membuat transaksi');
        }

        // hapus session keranjang belanja 
        $this->cart->destroy();
        return redirect()->to(base_url());
    }

    public function history()
    {
        $username = session()->get('username'); 
     
        $transactions = $this->transactionModel->where('username', $username)->findAll();
        $transactionIds = array_column($transactions, 'id');

        $products = $this->transactionDetailModel->getProductsByTransactionIds($transactionIds);

        $data = [
            'username'     => $username,
            'transactions' => $transactions,
            'products'     => $products
        ]; 

        return view('v_history', $data);
    }
}