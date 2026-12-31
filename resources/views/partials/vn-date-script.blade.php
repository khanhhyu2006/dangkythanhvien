<script>
document.addEventListener('input', (event) => {
    const input = event.target;
    if (!input || !input.classList || !input.classList.contains('vn-date-input')) return;
    const digits = input.value.replace(/\D/g, '').slice(0, 8);
    let formatted = digits;
    if (digits.length > 4) {
        formatted = `${digits.slice(0, 2)}/${digits.slice(2, 4)}/${digits.slice(4)}`;
    } else if (digits.length > 2) {
        formatted = `${digits.slice(0, 2)}/${digits.slice(2)}`;
    }
    if (input.value !== formatted) {
        input.value = formatted;
    }
    const picker = input.closest('.vn-date-wrap')?.querySelector('.vn-date-picker');
    if (picker && digits.length === 8) {
        const day = digits.slice(0, 2);
        const month = digits.slice(2, 4);
        const year = digits.slice(4, 8);
        picker.value = `${year}-${month}-${day}`;
    } else if (picker && digits.length === 0) {
        picker.value = '';
    }
});

document.addEventListener('click', (event) => {
    const trigger = event.target?.closest?.('.vn-date-trigger');
    if (!trigger) return;
    const picker = trigger.closest('.vn-date-wrap')?.querySelector('.vn-date-picker');
    if (!picker) return;
    if (typeof picker.showPicker === 'function') {
        try {
            picker.showPicker();
            return;
        } catch {}
    }
    picker.focus();
    picker.click();
});

document.addEventListener('change', (event) => {
    const picker = event.target;
    if (!picker || !picker.classList || !picker.classList.contains('vn-date-picker')) return;
    const input = picker.closest('.vn-date-wrap')?.querySelector('.vn-date-input');
    if (!input) return;
    if (!picker.value) {
        input.value = '';
        return;
    }
    const parts = picker.value.split('-');
    if (parts.length === 3) {
        input.value = `${parts[2]}/${parts[1]}/${parts[0]}`;
        input.dispatchEvent(new Event('change', { bubbles: true }));
    }
});
</script>
