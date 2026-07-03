<?= $this->extend('layout') ?>
<?= $this->section('content') ?>

<div class="row">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><strong>Detail Pesanan</strong></div>
            <div class="card-body">
                <?= form_open('buy', 'class="row g-3"') ?>

                <?= form_hidden('username', session()->get('username')) ?>
                <?= form_input(['type' => 'hidden', 'name' => 'total_harga', 'id' => 'total_harga']) ?>
                <?= form_hidden('diskon', (string) $diskon_nominal) ?>

                <div class="col-12">
                    <?= form_label('Nama', 'nama', ['class' => 'form-label']) ?>
                    <?= form_input([
                        'name'     => 'nama',
                        'id'       => 'nama',
                        'class'    => 'form-control',
                        'value'    => session()->get('username'),
                        'readonly' => true]) ?>
                </div>
                <div class="col-12">
                    <?= form_label('Alamat', 'alamat', ['class' => 'form-label']) ?>
                    <?= form_input([
                        'name'  => 'alamat',
                        'id'    => 'alamat',
                        'class' => 'form-control']) ?>
                </div>
                <div class="col-12">
                    <?= form_label('Kelurahan', 'kelurahan', ['class' => 'form-label']) ?>
                    <?= form_dropdown('kelurahan', [], '', ['id' => 'kelurahan', 'class' => 'form-control']) ?>
                </div>
                <div class="col-12">
                    <?= form_label('Layanan', 'layanan', ['class' => 'form-label']) ?>
                    <?= form_dropdown('layanan', [], '', ['id' => 'layanan', 'class' => 'form-control']) ?>
                </div>
                <div class="col-12">
                    <?= form_label('Ongkir', 'ongkir', ['class' => 'form-label']) ?>
                    <?= form_input([
                        'name'     => 'ongkir',
                        'id'       => 'ongkir',
                        'class'    => 'form-control',
                        'readonly' => true]) ?>
                </div>
                <div class="col-12">
                    <?= form_label('Kode Kupon', 'kupon_code', ['class' => 'form-label']) ?>
                    <?= form_input([
                        'name'        => 'kupon_code',
                        'id'          => 'kupon_code',
                        'class'       => 'form-control',
                        'placeholder' => 'Masukkan kode kupon (opsional)']) ?>
                    <small class="text-muted">Tersedia: HEMAT20, HEMAT30, MEMBER25</small>
                    <div id="kupon_info" class="mt-1"></div>
                </div>
                <div class="col-12">
                    <?= form_submit('submit', 'Buat Pesanan', ['class' => 'btn btn-primary w-100']) ?>
                </div>

                <?= form_close() ?>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><strong>Ringkasan Pesanan</strong></div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Harga</th>
                            <th>Jumlah</th>
                            <th>Sub Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($items)) : foreach ($items as $item) : ?>
                            <tr>
                                <td><?= $item['name'] ?></td>
                                <td><?= number_to_currency($item['price'], 'IDR') ?></td>
                                <td><?= $item['qty'] ?></td>
                                <td><?= number_to_currency($item['price'] * $item['qty'], 'IDR') ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3">Subtotal</td>
                            <td><?= number_to_currency($total, 'IDR') ?></td>
                        </tr>
                        <?php if ($diskon_nominal > 0) : ?>
                        <tr>
                            <td colspan="3" class="text-success">Diskon Qty (<?= $diskon_persen ?>%)</td>
                            <td class="text-success">-<?= number_to_currency($diskon_nominal, 'IDR') ?></td>
                        </tr>
                        <?php endif; ?>
                        <tr id="row_diskon_kupon" style="display:none">
                            <td colspan="3" class="text-danger">Diskon Kupon (<span id="kupon_persen">0</span>%)</td>
                            <td class="text-danger">-<span id="kupon_nominal_display">0</span></td>
                        </tr>
                        <tr>
                            <td colspan="3">PPN (12%)</td>
                            <td><?= number_to_currency($ppn_nominal, 'IDR') ?></td>
                        </tr>
                        <tr>
                            <td colspan="3">Biaya Admin (<?= $biaya_admin_persen ?>%)</td>
                            <td><?= number_to_currency($biaya_admin_nominal, 'IDR') ?></td>
                        </tr>
                        <tr>
                            <td colspan="3"><strong>Subtotal (+PPN+Admin-Kupon)</strong></td>
                            <td><strong><span id="subtotal_after"><?= number_to_currency($total - $diskon_nominal + $ppn_nominal + $biaya_admin_nominal, 'IDR') ?></span></strong></td>
                        </tr>
                        <tr class="table-primary">
                            <td colspan="3"><strong>Grand Total (incl. Ongkir)</strong></td>
                            <td><strong><span id="total"><?= number_to_currency($total - $diskon_nominal + $ppn_nominal + $biaya_admin_nominal, 'IDR') ?></span></strong></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('script') ?>
<script>
$(document).ready(function () {

    // Nilai dari server (PHP)
    const subtotal        = <?= $total ?>;
    const diskonQty       = <?= $diskon_nominal ?>;
    const ppn             = <?= $ppn_nominal ?>;
    const biayaAdmin      = <?= $biaya_admin_nominal ?>;

    // Daftar kupon valid (untuk preview real-time di client)
    const kuponList = {
        'HEMAT20' : 20,
        'HEMAT30' : 30,
        'MEMBER25': 25,
    };

    let ongkir       = 0;
    let diskonKupon  = 0;

    hitungTotal();

    function hitungTotal() {
        const subtotalAfter = subtotal - diskonQty - diskonKupon + ppn + biayaAdmin;
        const grandTotal    = subtotalAfter + ongkir;

        $("#ongkir").val(ongkir);
        $("#subtotal_after").text(formatIDR(subtotalAfter));
        $("#total").text(formatIDR(grandTotal));
        $("#total_harga").val(grandTotal);
    }

    function formatIDR(amount) {
        return 'IDR\u00a0' + Math.round(amount).toLocaleString('id-ID');
    }

    // Preview kupon real-time
    $("#kupon_code").on("input", function () {
        const kode   = $(this).val().toUpperCase().trim();
        const persen = kuponList[kode];

        if (persen !== undefined) {
            diskonKupon = subtotal * (persen / 100);
            $("#row_diskon_kupon").show();
            $("#kupon_persen").text(persen);
            $("#kupon_nominal_display").text(formatIDR(diskonKupon));
            $("#kupon_info").html('<span class="text-success"><i class="bi bi-check-circle"></i> Kupon valid! Diskon ' + persen + '%</span>');
        } else {
            diskonKupon = 0;
            $("#row_diskon_kupon").hide();
            $("#kupon_info").html(kode.length > 0 ? '<span class="text-danger"><i class="bi bi-x-circle"></i> Kode kupon tidak valid</span>' : '');
        }

        hitungTotal();
    });

    // Select2 untuk kelurahan
    $('#kelurahan').select2({
        placeholder: 'Cari daerah tujuan',
        minimumInputLength: 3,
        ajax: {
            url: '<?= site_url('ajax/destinations') ?>',
            dataType: 'json',
            delay: 300,
            data: function (params) { return { q: params.term }; },
            processResults: function (data) { return data; },
            cache: true
        }
    });

    $("#kelurahan").on('change', function () {
        const id_kelurahan = $(this).val();
        $("#layanan").empty();
        ongkir = 0;
        hitungTotal();

        $.ajax({
            url: "<?= site_url('ajax/costs') ?>",
            dataType: "json",
            data: { destination: id_kelurahan },
            success: function (data) {
                data.forEach(function (item) {
                    $("#layanan").append(
                        $('<option>', {
                            value: item.cost,
                            text: `${item.description} (${item.service}) : estimasi ${item.etd}`
                        })
                    );
                });
                // trigger agar ongkir langsung terhitung dari opsi pertama
                $("#layanan").trigger('change');
            }
        });
    });

    $("#layanan").on('change', function () {
        ongkir = parseInt($(this).val()) || 0;
        hitungTotal();
    });
});
</script>
<?= $this->endSection() ?>
