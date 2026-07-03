<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<?php
if (session()->getFlashData('success')) {
?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?= session()->getFlashData('success') ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php
}
?>
<?php echo form_open('keranjang/edit') ?>
<!-- Table with stripped rows -->
<table class="table">
    <thead>
        <tr>
            <th scope="col">Nama</th>
            <th scope="col">Foto</th>
            <th scope="col">Harga</th>
            <th scope="col">Jumlah</th>
            <th scope="col">Subtotal</th>
            <th scope="col">Aksi</th> 
        </tr>
    </thead>
    <tbody>
        <?php
        $i = 1;
        if (!empty($items)) :
            foreach ($items as $index => $item) :
        ?>
                <tr>
                    <td><?php echo $item['name'] ?></td>
                    <td><img src="<?php echo base_url() . "img/" . $item['options']['foto'] ?>" width="100px"></td>
                    <td><?php echo number_to_currency($item['price'], 'IDR') ?></td>
                    <td><input type="number" min="1" name="qty<?php echo $i++ ?>" class="form-control qty-input" value="<?php echo $item['qty'] ?>" data-price="<?php echo $item['price'] ?>"></td>
                    <td class="subtotal-cell"><?php echo number_to_currency($item['subtotal'], 'IDR') ?></td>
                    <td>
                        <a href="<?php echo base_url('keranjang/delete/' . $item['rowid'] . '') ?>" class="btn btn-danger"><i class="bi bi-trash"></i></a>
                    </td> 
                </tr>
        <?php
            endforeach;
        endif;
        ?>
    </tbody>
</table> 
<!-- End Table with stripped rows -->
 <div class="alert alert-info" id="total-display">
    <?php echo "Total = " . number_to_currency($total, 'IDR') ?>
</div>

<button type="submit" class="btn btn-primary">Perbarui Keranjang</button>
<a class="btn btn-warning" href="<?php echo base_url() ?>keranjang/clear">Kosongkan Keranjang</a>
<?php if (!empty($items)) : ?>
    <button type="submit" name="goto_checkout" value="1" class="btn btn-success">Selesai Belanja</button>
<?php endif; ?>
<?php echo form_close() ?>

<script>
function formatRupiah(amount) {
    return 'IDR\u00a0' + amount.toLocaleString('id-ID');
}

function hitungUlang() {
    let grandTotal = 0;

    document.querySelectorAll('.qty-input').forEach(function(input) {
        const qty      = parseInt(input.value) || 0;
        const price    = parseFloat(input.getAttribute('data-price')) || 0;
        const subtotal = qty * price;

        const row = input.closest('tr');
        row.querySelector('.subtotal-cell').textContent = formatRupiah(subtotal);

        grandTotal += subtotal;
    });

    document.getElementById('total-display').textContent = 'Total = ' + formatRupiah(grandTotal);
}

// Auto-submit dengan debounce 800ms setelah qty diubah
let debounceTimer;
document.querySelectorAll('.qty-input').forEach(function(input) {
    input.addEventListener('input', function() {
        hitungUlang();

        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(function() {
            document.querySelector('form').submit();
        }, 800);
    });
});
</script>

<?= $this->endSection() ?>