<div class="period-filter-control">
    <div class="filter-field">
        <span class="filter-label">Tanggal mulai</span>
        <span class="date-picker" data-date-picker>
            <button type="button" class="periode-select date-picker-button" data-date-open aria-label="Pilih tanggal mulai">
                <span data-date-display>{{ \App\Support\FinancialReportPeriod::formatDate($tanggalMulai) }}</span>
                <i class="fa-solid fa-calendar-days" aria-hidden="true"></i>
            </button>
            <input class="date-picker-input" type="date" name="tanggal_mulai" value="{{ $tanggalMulai }}" aria-label="Tanggal mulai" required>
        </span>
    </div>
    <div class="filter-field">
        <span class="filter-label">Tanggal akhir</span>
        <span class="date-picker" data-date-picker>
            <button type="button" class="periode-select date-picker-button" data-date-open aria-label="Pilih tanggal akhir">
                <span data-date-display>{{ \App\Support\FinancialReportPeriod::formatDate($tanggalAkhir) }}</span>
                <i class="fa-solid fa-calendar-days" aria-hidden="true"></i>
            </button>
            <input class="date-picker-input" type="date" name="tanggal_akhir" value="{{ $tanggalAkhir }}" aria-label="Tanggal akhir" required>
        </span>
    </div>
</div>
<script>
    (() => {
        const months = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];
        document.querySelectorAll('[data-date-picker]').forEach(picker => {
            const input = picker.querySelector('input[type="date"]');
            const display = picker.querySelector('[data-date-display]');
            const button = picker.querySelector('[data-date-open]');
            const updateDisplay = () => {
                if (!input.value) {
                    display.textContent = '';
                    return;
                }
                const [year, month, day] = input.value.split('-');
                display.textContent = `${Number(day)} ${months[Number(month) - 1]} ${year}`;
            };

            updateDisplay();
            input.addEventListener('change', updateDisplay);
            button.addEventListener('click', () => {
                if (typeof input.showPicker === 'function') {
                    input.showPicker();
                } else {
                    input.click();
                }
            });
        });
    })();
</script>
