<? 
// app/Http/Controllers/DashboardController.php
public function index() {
    $totalPendapatan = TransaksiBankKas::where('tipe_transaksi', 'in')->whereMonth('tgl_transaksi', now()->month)->sum('total_transaksi');
    $totalPengeluaran = TransaksiBankKas::where('tipe_transaksi', 'out')->whereMonth('tgl_transaksi', now()->month)->sum('total_transaksi');
    $latestTransactions = TransaksiBankKas::latest()->take(5)->get();

    return view('dashboard', compact('totalPendapatan', 'totalPengeluaran', 'latestTransactions'));
}