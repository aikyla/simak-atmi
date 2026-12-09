<div class="period-filter-control" data-period-filter>
    <div class="period-mode-options" role="group" aria-label="Jenis rentang laporan">
        <label>
            <input type="radio" name="periode_mode" value="dates" @checked($periodMode === 'dates')>
            Rentang tanggal
        </label>
        <label>
            <input type="radio" name="periode_mode" value="months" @checked($periodMode === 'months')>
            Bulan penuh
        </label>
    </div>
    <fieldset class="period-inputs" data-period-fields="dates" @disabled($periodMode !== 'dates')>
        <label class="filter-field">
            <span class="filter-label">Tanggal mulai</span>
            <input class="periode-select date-select" type="date" name="tanggal_mulai" value="{{ $tanggalMulai }}">
        </label>
        <label class="filter-field">
            <span class="filter-label">Tanggal akhir</span>
            <input class="periode-select date-select" type="date" name="tanggal_akhir" value="{{ $tanggalAkhir }}">
        </label>
    </fieldset>
    <fieldset class="period-inputs" data-period-fields="months" @disabled($periodMode !== 'months')>
        <label class="filter-field">
            <span class="filter-label">Bulan mulai</span>
            <input class="periode-select date-select" type="month" name="bulan_mulai" value="{{ $bulanMulai }}">
        </label>
        <label class="filter-field">
            <span class="filter-label">Bulan akhir</span>
            <input class="periode-select date-select" type="month" name="bulan_akhir" value="{{ $bulanAkhir }}">
        </label>
    </fieldset>
</div>
<script>
    (() => {
        document.querySelectorAll('[data-period-filter]').forEach(filter => {
            filter.querySelectorAll('input[name="periode_mode"]').forEach(radio => {
                radio.addEventListener('change', () => {
                    filter.querySelectorAll('[data-period-fields]').forEach(fields => {
                        fields.disabled = fields.dataset.periodFields !== radio.value;
                    });
                });
            });
        });
    })();
</script>
