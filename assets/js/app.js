document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm || 'Lanjutkan tindakan ini?')) {
            event.preventDefault();
        }
    });
});

const sidebar = document.querySelector('#sidebar');
const sidebarToggle = document.querySelector('[data-sidebar-toggle]');
const mobileSidebarToggle = document.querySelector('[data-mobile-sidebar-toggle]');
const sidebarStorageKey = 'praktikumflow-sidebar-collapsed';
const isMobileSidebar = () => window.matchMedia('(max-width: 800px)').matches;

if (sidebar && sidebarToggle) {
    if (!isMobileSidebar() && localStorage.getItem(sidebarStorageKey) === 'true') {
        document.body.classList.add('sidebar-collapsed');
        sidebarToggle.setAttribute('aria-expanded', 'false');
        sidebarToggle.setAttribute('aria-label', 'Buka sidebar');
        sidebarToggle.setAttribute('title', 'Buka sidebar');
    }

    sidebarToggle.addEventListener('click', () => {
        if (isMobileSidebar()) {
            sidebar.classList.remove('open');
            mobileSidebarToggle?.setAttribute('aria-expanded', 'false');
            mobileSidebarToggle?.setAttribute('aria-label', 'Buka navigasi');
            return;
        }

        const isCollapsed = document.body.classList.toggle('sidebar-collapsed');
        localStorage.setItem(sidebarStorageKey, String(isCollapsed));
        sidebarToggle.setAttribute('aria-expanded', String(!isCollapsed));
        sidebarToggle.setAttribute('aria-label', isCollapsed ? 'Buka sidebar' : 'Ciutkan sidebar');
        sidebarToggle.setAttribute('title', isCollapsed ? 'Buka sidebar' : 'Ciutkan sidebar');
    });
}

if (sidebar && mobileSidebarToggle) {
    mobileSidebarToggle.addEventListener('click', () => {
        const isOpen = sidebar.classList.toggle('open');
        mobileSidebarToggle.setAttribute('aria-expanded', String(isOpen));
        mobileSidebarToggle.setAttribute('aria-label', isOpen ? 'Tutup navigasi' : 'Buka navigasi');
    });

    window.addEventListener('resize', () => {
        if (!isMobileSidebar()) {
            sidebar.classList.remove('open');
            mobileSidebarToggle.setAttribute('aria-expanded', 'false');
            mobileSidebarToggle.setAttribute('aria-label', 'Buka navigasi');
        }
    });
}

const bookingMaterialsForm = document.querySelector('[data-booking-materials-form]');
if (bookingMaterialsForm) {
    const materialList = bookingMaterialsForm.querySelector('[data-material-list]');
    const materialTemplate = bookingMaterialsForm.querySelector('#booking-material-template');
    const addMaterialButton = bookingMaterialsForm.querySelector('[data-add-material]');
    const meetingTotal = bookingMaterialsForm.querySelector('[data-meeting-total]');

    const updateMaterialSummary = () => {
        const rows = [...materialList.querySelectorAll('[data-material-row]')];
        const total = rows.reduce((sum, row) => {
            const selection = row.querySelector('[name="material_meetings[]"]').value;
            const customField = row.querySelector('[name="material_custom_meetings[]"]');
            const customCount = row.querySelector('[data-custom-count-field]');
            const usesCustomCount = selection === 'other';
            customCount.hidden = !usesCustomCount;
            customField.required = usesCustomCount;
            if (!usesCustomCount) {
                customField.value = '';
            }
            return sum + Number(usesCustomCount ? customField.value || 0 : selection);
        }, 0);
        meetingTotal.textContent = total > 10
            ? `Total ${total} pertemuan melebihi batas maksimal 10. Kurangi jumlah pertemuan materi.`
            : `Total: ${total} pertemuan dari maksimal 10. Jadwal dimulai minggu ke-3, mulai dari minggu ke-3–9 (sebelum UTS) dan dilanjutkan minggu ke-11–13 (setelah UTS), serta dapat berlangsung maksimal 10 pertemuan. Tidak ada praktikum pada minggu UTS ke-10 dan minggu UAS ke-15. Tanggal yang sudah lewat tidak dapat diajukan.`;
        addMaterialButton.disabled = rows.length >= 6;
        rows.forEach((row) => {
            row.querySelector('[data-remove-material]').disabled = rows.length === 1;
        });
        return total;
    };

    addMaterialButton.addEventListener('click', () => {
        if (materialList.querySelectorAll('[data-material-row]').length >= 6) {
            return;
        }
        materialList.append(materialTemplate.content.firstElementChild.cloneNode(true));
        updateMaterialSummary();
    });

    materialList.addEventListener('click', (event) => {
        const removeButton = event.target.closest('[data-remove-material]');
        if (removeButton && materialList.querySelectorAll('[data-material-row]').length > 1) {
            removeButton.closest('[data-material-row]').remove();
            updateMaterialSummary();
        }
    });

    materialList.addEventListener('change', (event) => {
        if (event.target.matches('[name="material_meetings[]"], [name="material_custom_meetings[]"]')) {
            updateMaterialSummary();
        }
    });

    materialList.addEventListener('input', (event) => {
        if (event.target.matches('[name="material_custom_meetings[]"]')) {
            updateMaterialSummary();
        }
    });

    bookingMaterialsForm.addEventListener('submit', (event) => {
        if (updateMaterialSummary() > 10) {
            event.preventDefault();
            meetingTotal.focus();
        }
    });

    updateMaterialSummary();
}

const confirmDialog = document.querySelector('#confirm-dialog');
if (confirmDialog && typeof confirmDialog.showModal === 'function') {
    const confirmMessage = confirmDialog.querySelector('#confirm-dialog-message');
    const confirmCancel = confirmDialog.querySelector('[data-confirm-cancel]');
    const confirmAccept = confirmDialog.querySelector('[data-confirm-accept]');
    let pendingForm = null;
    let confirmedForm = null;

    document.querySelectorAll('form[data-confirm-dialog]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form === confirmedForm) {
                confirmedForm = null;
                return;
            }

            event.preventDefault();
            pendingForm = form;
            confirmMessage.textContent = form.dataset.confirmDialog || 'Yakin ingin melanjutkan tindakan ini?';
            confirmDialog.showModal();
        });
    });

    confirmCancel.addEventListener('click', () => {
        pendingForm = null;
        confirmDialog.close();
    });

    confirmDialog.addEventListener('cancel', () => {
        pendingForm = null;
    });

    confirmAccept.addEventListener('click', () => {
        if (!pendingForm) {
            return;
        }

        confirmedForm = pendingForm;
        pendingForm = null;
        confirmDialog.close();
        if (typeof confirmedForm.requestSubmit === 'function') {
            confirmedForm.requestSubmit();
        } else {
            confirmedForm.submit();
        }
    });
} else {
    document.querySelectorAll('form[data-confirm-dialog]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirmDialog || 'Yakin ingin melanjutkan tindakan ini?')) {
                event.preventDefault();
            }
        });
    });
}

document.querySelectorAll('.password-toggle').forEach((button) => {
    button.addEventListener('click', () => {
        const input = button.parentElement.querySelector('input');
        const isVisible = input.type === 'text';

        input.type = isVisible ? 'password' : 'text';
        const label = isVisible ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi';
        button.setAttribute('aria-label', label);
        button.setAttribute('title', label);
        button.setAttribute('aria-pressed', String(!isVisible));
    });
});
