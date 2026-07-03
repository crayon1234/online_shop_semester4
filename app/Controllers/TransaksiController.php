<?php

namespace App\Controllers;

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
        helper(['number', 'form', 'diskon', 'transaksi']);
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
        $i = 1;
        foreach ($this->cart->contents() as $item) {
            $qty = $this->request->getPost('qty' . $i++);

            $this->cart->update([
                'rowid' => $item['rowid'],
                'qty'   => $qty
            ]);
        }

        // Jika klik "Selesai Belanja", langsung redirect ke checkout
        if ($this->request->getPost('goto_checkout')) {
            return redirect()->to(base_url('checkout'));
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

        public function checkout()
    {  
        $service = new RajaOngkirService();
        $response = $service->getDestination('semarang');
        $response2 = $service->getCost('64999','65042','1000','jne');

        // Hitung komponen untuk preview di halaman checkout
        $cartItems  = $this->cart->contents();
        $totalUnit  = 0;
        foreach ($cartItems as $item) {
            $totalUnit += $item['qty'];
        }
        $subtotal       = $this->cart->total();
        $diskon         = hitung_diskon($totalUnit, $subtotal);
        $ppn            = hitung_ppn($subtotal);
        $biaya_admin    = hitung_biaya_admin($subtotal);

        $data = [
            'items'              => $cartItems,
            'total'              => $subtotal,
            'total_unit'         => $totalUnit,
            'diskon_persen'      => $diskon['persen'],
            'diskon_nominal'     => $diskon['nominal'],
            'ppn_nominal'        => $ppn,
            'biaya_admin_persen' => $biaya_admin['persen'],
            'biaya_admin_nominal'=> $biaya_admin['nominal'],
            'response'           => $response,
            'response2'          => $response2,
        ];

        return view('v_checkout', $data);
    }

    public function destinations()
    {
        $search = $this->request->getGet('q'); 

        $results = [
            'id'   => $search,
            'text' => $search
        ];

        if (empty($search)) {
            return $this->response->setJSON([
                'results' => []
            ]);
        }
        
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
        $origin = '64999';
        $destination = $this->request->getGet('destination');
        $weight = '1000';
        $courier = 'jne'; 

        $service = new RajaOngkirService();
        $response = $service->getCost($origin, $destination, $weight, $courier);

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

        return $this->response->setJSON($results);
    }

    public function buy()
    { 
        $cartItems = $this->cart->contents();
    
        if (empty($cartItems)) {
            return redirect()->back();
        }
    
        $db = \Config\Database::connect();
        $db->transStart(); 
    
        $subtotal  = 0;
        $totalUnit = 0;
        foreach ($cartItems as $item) {
            $subtotal  += $item['qty'] * $item['price'];
            $totalUnit += $item['qty'];
        }
    
        // 1. Diskon qty (dari tugas sebelumnya)
        $diskon        = hitung_diskon($totalUnit, $subtotal);
        $diskonNominal = $diskon['nominal'];

        // 2. Kupon promo (dari form)
        $kuponCode    = strtoupper(trim($this->request->getPost('kupon_code') ?? ''));
        $diskonKupon  = hitung_diskon_kupon($subtotal, $kuponCode);
        $diskonKuponNominal = $diskonKupon['nominal'];
        // Simpan kode kupon kosong jika tidak valid
        $kuponSimpan  = $diskonKupon['valid'] ? $kuponCode : null;

        // 3. PPN 12% dari total harga (sebelum diskon kupon, sesuai soal)
        $ppnNominal        = hitung_ppn($subtotal);

        // 4. Biaya admin berjenjang dari total harga
        $biayaAdmin        = hitung_biaya_admin($subtotal);
        $biayaAdminNominal = $biayaAdmin['nominal'];

        $ongkir = (int) $this->request->getPost('ongkir');

        // Grand total = subtotal - diskon_qty - diskon_kupon + ppn + biaya_admin + ongkir
        $grandTotal = ($subtotal - $diskonNominal - $diskonKuponNominal + $ppnNominal + $biayaAdminNominal) + $ongkir;
    
        $transaction = [
            'username'     => $this->request->getPost('username'),
            'alamat'       => $this->request->getPost('alamat'),
            'ongkir'       => $ongkir,
            'diskon'       => $diskonNominal,
            'ppn'          => $ppnNominal,
            'biaya_admin'  => $biayaAdminNominal,
            'kupon_code'   => $kuponSimpan,
            'diskon_kupon' => $diskonKuponNominal,
            'total_harga'  => $grandTotal,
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
    
        //hapus session keranjang belanja 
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
            'username'      => $username,
            'transactions'  => $transactions,
            'products'      => $products
        ]; 
    
        return view('v_history', $data);
    }
}


