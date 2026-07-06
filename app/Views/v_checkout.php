<?= $this->extend('layout') ?>
<?= $this->section('content') ?>

<?= form_open('buy', 'class="row g-3"') ?>

<?= form_hidden('username', session()->get('username')) ?>
<input type="hidden" name="total_harga" id="total_harga" value="">

<div class="row">
    <div class="col-lg-6">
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
        
        <!-- Input Kupon -->
        <div class="col-12 mt-3">
            <?= form_label('Kode Kupon', 'kupon_code', ['class' => 'form-label font-weight-bold']) ?>
            <?= form_input([
                'name'        => 'kupon_code',
                'id'          => 'kupon_code',
                'class'       => 'form-control',
                'value'       => esc($kuponCode ?? ''),
                'placeholder' => 'Masukkan kode kupon jika ada'
            ]) ?>
            <small class="text-muted">Tersedia: HEMAT (15%), SUPER (20%)</small>
        </div>

        <div class="col-12 mt-3">
            <?= form_submit('submit', 'Buat Pesanan', ['class' => 'btn btn-primary']) ?>
        </div>
    </div>

    <div class="col-lg-6">
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">Nama</th>
                    <th scope="col">Harga</th>
                    <th scope="col">Jumlah</th>
                    <th scope="col">Sub Total</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                if (!empty($items)) :
                    foreach ($items as $index => $item) :
                ?>
                        <tr>
                            <td><?= $item['name'] ?></td>
                            <td><?= number_to_currency($item['price'], 'IDR') ?></td>
                            <td><?= $item['qty'] ?></td>
                            <td><?= number_to_currency($item['price'] * $item['qty'], 'IDR') ?></td>
                        </tr>
                <?php
                    endforeach;
                endif;
                ?>
                <tr>
                    <td colspan="2"></td>
                    <td>Subtotal Belanja</td>
                    <td><?= number_to_currency($total, 'IDR') ?></td>
                </tr>
                
                <!-- PERBAIKAN 1: Memberikan id pada text dan nominal diskon kupon -->
                <tr style="color: red;">
                    <td colspan="2"></td>
                    <td id="diskon-text">Diskon Kupon</td>
                    <td id="diskon-nominal">-IDR 0</td>
                </tr>

                <tr>
                    <td colspan="2"></td>
                    <td>Biaya Admin</td>
                    <td><?= number_to_currency(($biayaAdmin ?? 0), 'IDR') ?></td>
                </tr>

                <tr style="color: green;">
                    <td colspan="2"></td>
                    <td>Cashback</td>
                    <td><?= number_to_currency(($cashback ?? 0), 'IDR') ?></td>
                </tr>

                <!-- PERBAIKAN 2: Memberikan id pada hasil akumulasi subtotal akhir -->
                <tr>
                    <td colspan="2"></td>
                    <td>Subtotal (+Admin -Kupon)</td>
                    <?php $subtotal_akhir = $total + ($biayaAdmin ?? 0); ?>
                    <td id="subtotal-akhir-text"><?= number_to_currency($subtotal_akhir, 'IDR') ?></td>
                </tr>

                <tr class="font-weight-bold h5 text-primary">
                    <td colspan="2"></td>
                    <td><strong>Grand Total</strong></td>
                    <td><strong><span id="total"><?= number_to_currency($subtotal_akhir, 'IDR') ?></span></strong></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<?= form_close() ?>

<?= $this->endSection() ?>

<?= $this->section('script') ?>
<script>
$(document).ready(function() {
    let ongkir = 0;
    let subtotal = <?= $total ?>;
    let biayaAdmin = <?= $biayaAdmin ?? 0 ?>;
    let diskonKupon = 0; // default awal diskon sebelum mengetik

    hitungTotal();

    // PERBAIKAN 3: Menambahkan fungsi logika matematika kupon secara langsung (real-time)
    $("#kupon_code").on('input change', function() {
        let kode = $(this).val().toUpperCase().trim();

        if (kode === "HEMAT") {
            diskonKupon = subtotal * 0.15; // Hitung potongan 15%
            $("#diskon-text").text("Diskon Kupon (HEMAT 15%)");
        } else if (kode === "SUPER") {
            diskonKupon = subtotal * 0.20; // Hitung potongan 20%
            $("#diskon-text").text("Diskon Kupon (SUPER 20%)");
        } else {
            diskonKupon = 0; // Jika kode dihapus atau salah ketik
            $("#diskon-text").text("Diskon Kupon");
        }

        // Tampilkan teks nominal diskon baru ke tabel rincian harga kanan
        $("#diskon-nominal").text(`-IDR ${diskonKupon.toLocaleString('id-ID')}`);
        hitungTotal(); // Panggil ulang hitung total belanjaan
    });

    function hitungTotal() {
        // RUMUS AKUMULASI UAS: Subtotal Belanja - Diskon + Biaya Admin
        let subtotalAkhir = subtotal - diskonKupon + biayaAdmin;
        
        // Grand Total Akhir ditambah Ongkir Pilihan Kurir
        let total = subtotalAkhir + ongkir;

        $("#ongkir").val(ongkir);
        $("#subtotal-akhir-text").text(`IDR ${subtotalAkhir.toLocaleString('id-ID')}`);
        $("#total").text(`IDR ${total.toLocaleString('id-ID')}`);
        $("#total_harga").val(total);
    }

    // --- Script Select2 dan Ajax Kelurahan bawaan kamu tetap aman tanpa diubah ---
    $('#kelurahan').select2({
        placeholder: 'Cari daerah tujuan',
        minimumInputLength: 3,
        ajax: {
            url: '<?= site_url('ajax/destinations') ?>',
            dataType: 'json',
            delay: 300,
            data: function(params) {
                return {
                    q: params.term
                };
            },
            processResults: function(data) {
                return data;
            },
            cache: true
        }
    });

    $("#kelurahan").on('change', function () {
        let id_kelurahan = $(this).val();

        $("#layanan").empty();
        ongkir = 0;
        hitungTotal();

        $.ajax({
            url: "<?= site_url('ajax/costs') ?>",
            dataType: "json",
            data: {
                destination: id_kelurahan
            },
            success: function (data) {
                $("#layanan").append($('<option>', { value: 0, text: '-- Pilih Layanan --' }));
                
                data.results.forEach(function (item) {
                    $("#layanan").append(
                        $('<option>', {
                            value: item.cost,
                            text: `${item.description} (${item.service}) : estimasi ${item.etd}`
                        })
                    );
                });
            }
        });
    });

    $("#layanan").on('change', function() {
        ongkir = parseInt($(this).val()) || 0;
        hitungTotal();
    });
});
</script>
<?= $this->endSection() ?>